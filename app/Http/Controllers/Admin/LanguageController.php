<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Language;
use App\Models\User;
use App\Services\Locales;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Registre des langues de la plateforme (Admin › Langues).
 * Règles : une seule langue par défaut, toujours active ; une langue utilisée ne peut pas être supprimée ;
 * activer une langue exige son fichier lang/{code}.json (sauf la langue source fr_CA).
 * Les clés absentes d'une traduction retombent sur le texte source français.
 */
class LanguageController extends Controller
{
    public function __construct(private Locales $locales) {}

    public function index(): Response
    {
        $languages = Language::ordered()->get()->map(fn (Language $language) => [
            ...$language->only(['id', 'code', 'name', 'native_name', 'url_prefix', 'is_active', 'is_default', 'for_communication', 'order']),
            'coverage'        => $this->locales->coverage($language->code),
            'is_source'       => $language->code === Locales::SOURCE,
            'customers_count' => $language->customersCount(),
            'users_count'     => User::where('locale', $language->code)->count(),
        ]);

        return Inertia::render('admin/Languages', [
            'languages' => $languages,
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/LanguageEdit', ['language' => null]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateLanguage($request);
        $validated['order'] = (int) Language::max('order') + 1;

        DB::transaction(function () use ($validated) {
            $language = Language::create($validated);
            $this->applyDefault($language);
        });

        return to_route('admin.languages')->with('success', __('Langue ajoutée.'));
    }

    public function edit(Language $language): Response
    {
        return Inertia::render('admin/LanguageEdit', [
            'language' => $language->only(['id', 'code', 'name', 'native_name', 'url_prefix', 'is_active', 'is_default', 'for_communication']),
        ]);
    }

    public function update(Request $request, Language $language): RedirectResponse
    {
        $validated = $this->validateLanguage($request, $language);

        DB::transaction(function () use ($language, $validated) {
            $language->update($validated);
            $this->applyDefault($language);
        });

        return to_route('admin.languages')->with('success', __('Langue mise à jour.'));
    }

    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array'],
            'ids.*' => ['integer', 'exists:languages,id'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['ids'] as $index => $id) {
                Language::whereKey($id)->update(['order' => $index + 1]);
            }
        });

        $this->locales->flush();

        return back();
    }

    public function destroy(Language $language): RedirectResponse
    {
        if ($language->is_default) {
            return back()->with('error', __('Impossible de supprimer la langue par défaut.'));
        }

        if (Customer::where('communication_language', $language->code)->exists()
            || User::where('locale', $language->code)->exists()) {
            return back()->with('error', __('Cette langue est utilisée par des clients ou des utilisateurs : désactivez-la plutôt.'));
        }

        $language->delete();

        return to_route('admin.languages')->with('success', __('Langue supprimée.'));
    }

    private function validateLanguage(Request $request, ?Language $language = null): array
    {
        $rules = [
            'name'              => ['required', 'string', 'max:100'],
            'native_name'       => ['required', 'string', 'max:100'],
            'url_prefix'        => ['required', 'string', 'max:10', 'regex:/^[a-z]{2,10}$/', Rule::unique('languages', 'url_prefix')->ignore($language?->id)],
            'is_active'         => ['boolean'],
            'is_default'        => ['boolean'],
            'for_communication' => ['boolean'],
        ];

        // Le code identifie la langue partout (fichiers, clients, factures) : non modifiable après création
        if (!$language) {
            $rules['code'] = ['required', 'string', 'max:10', 'regex:'.Language::CODE_REGEX, 'unique:languages,code'];
        }

        $validated = $request->validate($rules, [
            'code.regex'       => __('Le code doit respecter le format langue_PAYS, par exemple fr_CA ou en_CA.'),
            'url_prefix.regex' => __('Le préfixe ne doit contenir que des lettres minuscules (2 à 10).'),
        ]);

        $code = $language?->code ?? $validated['code'];
        $validated['is_default'] = (bool) ($validated['is_default'] ?? false);
        $validated['is_active'] = (bool) ($validated['is_active'] ?? false) || $validated['is_default'];
        $validated['for_communication'] = (bool) ($validated['for_communication'] ?? false);

        $errors = [];

        if ($language?->is_default && !$validated['is_default']) {
            $errors['is_default'] = __('Il faut toujours une langue par défaut : choisissez-en une autre pour la remplacer.');
        }

        if ($validated['is_active'] && $code !== Locales::SOURCE && !File::exists(lang_path("{$code}.json"))) {
            $errors['is_active'] = __('Le fichier de traduction lang/:code.json est introuvable : la langue ne peut pas être activée.', ['code' => $code]);
        }

        if ($language && $language->for_communication && !$validated['for_communication']
            && Customer::where('communication_language', $code)->exists()) {
            $errors['for_communication'] = __('Des clients utilisent cette langue de communication : modifiez d\'abord leur fiche.');
        }

        if ($errors) {
            throw ValidationException::withMessages($errors);
        }

        return $validated;
    }

    /** Une seule langue par défaut : si celle-ci le devient, les autres perdent ce statut. */
    private function applyDefault(Language $language): void
    {
        if ($language->is_default) {
            Language::whereKeyNot($language->id)->where('is_default', true)->update(['is_default' => false]);
            $this->locales->flush();
        }
    }
}
