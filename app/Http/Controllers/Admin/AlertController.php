<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Alert;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AlertController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/Alerts', [
            'alerts' => Alert::ordered()->get(),
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('admin/AlertEdit', [
            'alert' => null,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateAlert($request);

        // Une nouvelle alerte s'affiche en premier
        DB::transaction(function () use ($validated) {
            Alert::query()->increment('order');
            Alert::create($validated + ['order' => 1]);
        });

        return to_route('admin.alerts')->with('success', __('Alerte créée.'));
    }

    public function edit(Alert $alert): Response
    {
        return Inertia::render('admin/AlertEdit', [
            'alert' => $alert,
        ]);
    }

    public function update(Request $request, Alert $alert): RedirectResponse
    {
        $validated = $this->validateAlert($request);

        $alert->update($validated);

        return to_route('admin.alerts')->with('success', __('Alerte mise à jour.'));
    }

    public function reorder(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'ids'   => ['required', 'array'],
            'ids.*' => ['integer', 'exists:alerts,id'],
        ]);

        DB::transaction(function () use ($validated) {
            foreach ($validated['ids'] as $index => $id) {
                Alert::whereKey($id)->update(['order' => $index + 1]);
            }
        });

        return back();
    }

    public function destroy(Alert $alert): RedirectResponse
    {
        $alert->delete();

        return to_route('admin.alerts')->with('success', __('Alerte supprimée.'));
    }

    private function validateAlert(Request $request): array
    {
        $validated = $request->validate([
            'content'   => ['required', 'string'],
            'starts_at' => ['nullable', 'date'],
            'ends_at'   => ['nullable', 'date', 'after:now'],
            'scope'     => ['required', Rule::in(['all', 'crm'])],
        ], [
            'content.required' => __('Le texte de l\'alerte est obligatoire.'),
            'ends_at.after'     => __('La date de fin doit être postérieure à maintenant.'),
        ]);

        if (!empty($validated['starts_at']) && !empty($validated['ends_at'])
            && Carbon::parse($validated['ends_at'])->lte(Carbon::parse($validated['starts_at']))) {
            throw ValidationException::withMessages([
                'ends_at' => __('La date de fin doit être postérieure à la date de début.'),
            ]);
        }

        return $validated;
    }
}
