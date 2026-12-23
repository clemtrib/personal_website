<?php

namespace App\Http\Controllers;

use App\Models\ServiceOffer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/**
 * Offres de service : affichées sur le portfolio (admin) et sur le profil public
 * des freelances abonnés (/freelancers/{slug}). Scopées par utilisateur.
 */
class ServiceOfferController extends Controller
{
    private function rules(): array
    {
        return [
            'title'          => ['required', 'string', 'max:255'],
            'audience'       => ['nullable', 'string', 'max:255'],
            'summary'        => ['required', 'string', 'max:600'],
            'deliverables'   => ['nullable', 'array', 'max:' . ServiceOffer::MAX_DELIVERABLES],
            'deliverables.*' => ['nullable', 'string', 'max:120'],
            'process'        => ['nullable', 'string', 'max:255'],
            'icon'           => ['nullable', Rule::in(ServiceOffer::ICONS)],
            'is_featured'    => ['boolean'],
            'is_visible'     => ['boolean'],
        ];
    }

    public function index()
    {
        $user = auth()->user();

        return Inertia::render('ServiceOffers', [
            'offers'   => $user->serviceOffers()->get(),
            'settings' => [
                'services_title' => $user->services_title,
                'services_intro' => $user->services_intro,
                'daily_rate'     => $user->daily_rate,
            ],
            'default_title'      => ServiceOffer::DEFAULT_TITLE,
            'default_daily_rate' => $user->isAdmin() ? config('site.tjm') : null,
            'public_url'         => $user->isAdmin()
                ? route('cv')
                : ($user->profile_visible && $user->slug ? route('freelancers.show', $user->slug) : null),
        ]);
    }

    public function create()
    {
        return Inertia::render('ServiceOffersForm', ['offer' => null, 'icons' => ServiceOffer::ICONS]);
    }

    public function store(Request $request)
    {
        $data = $this->normalize($request->validate($this->rules()));
        $user = auth()->user();

        try {
            DB::transaction(function () use ($data, $user) {
                $offer = $user->serviceOffers()->create(array_merge($data, [
                    'order' => (int) $user->serviceOffers()->max('order') + 1,
                ]));
                $this->ensureSingleFeatured($offer);
            });
            $this->forgetCacheIfAdmin();

            return to_route('service-offers')->with('success', __('Offre créée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function edit(ServiceOffer $offer)
    {
        abort_if($offer->user_id !== auth()->id(), 403);

        return Inertia::render('ServiceOffersForm', ['offer' => $offer, 'icons' => ServiceOffer::ICONS]);
    }

    public function update(Request $request, ServiceOffer $offer)
    {
        abort_if($offer->user_id !== auth()->id(), 403);
        $data = $this->normalize($request->validate($this->rules()));

        try {
            DB::transaction(function () use ($offer, $data) {
                $offer->update($data);
                $this->ensureSingleFeatured($offer);
            });
            $this->forgetCacheIfAdmin();

            return to_route('service-offers')->with('success', __('Offre modifiée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    public function toggleVisibility(ServiceOffer $offer)
    {
        abort_if($offer->user_id !== auth()->id(), 403);
        $offer->update(['is_visible' => !$offer->is_visible]);
        $this->forgetCacheIfAdmin();

        return back()->with('success', $offer->is_visible ? __('Offre publiée') : __('Offre masquée'));
    }

    public function reorder(Request $request)
    {
        $data = $request->validate([
            'offers'         => ['required', 'array'],
            'offers.*.id'    => ['required', 'integer'],
            'offers.*.order' => ['required', 'integer', 'min:0'],
        ]);

        foreach ($data['offers'] as $item) {
            ServiceOffer::where('id', $item['id'])
                ->where('user_id', auth()->id())
                ->update(['order' => $item['order']]);
        }
        $this->forgetCacheIfAdmin();

        return response()->json(['success' => true]);
    }

    public function destroy(ServiceOffer $offer)
    {
        abort_if($offer->user_id !== auth()->id(), 403);

        try {
            $offer->delete();
            $this->forgetCacheIfAdmin();

            return to_route('service-offers')->with('success', __('Offre supprimée avec succès'));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * Titre / introduction de la section et TJM.
     */
    public function updateSettings(Request $request)
    {
        $data = $request->validate([
            'services_title' => ['nullable', 'string', 'max:100'],
            'services_intro' => ['nullable', 'string', 'max:500'],
            'daily_rate'     => ['nullable', 'integer', 'min:1', 'max:100000'],
        ]);

        $request->user()->update($data);
        $this->forgetCacheIfAdmin();

        return back()->with('success', __('Paramètres enregistrés'));
    }

    /**
     * Ajoute les offres suggérées (point de départ modifiable).
     */
    public function addSuggestions()
    {
        $user = auth()->user();

        DB::transaction(function () use ($user) {
            $order = (int) $user->serviceOffers()->max('order');
            $hasFeatured = $user->serviceOffers()->where('is_featured', true)->exists();

            foreach (ServiceOffer::suggestions() as $suggestion) {
                $user->serviceOffers()->create(array_merge($suggestion, [
                    'is_featured' => $suggestion['is_featured'] && !$hasFeatured,
                    'is_visible'  => true,
                    'order'       => ++$order,
                ]));
            }
        });
        $this->forgetCacheIfAdmin();

        return back()->with('success', __('Offres suggérées ajoutées : adaptez-les à votre activité'));
    }

    private function normalize(array $data): array
    {
        $data['deliverables'] = array_values(array_filter(
            array_map(fn($d) => trim((string) $d), $data['deliverables'] ?? []),
            fn($d) => $d !== ''
        ));
        $data['is_featured'] = (bool) ($data['is_featured'] ?? false);
        $data['is_visible']  = (bool) ($data['is_visible'] ?? true);

        return $data;
    }

    /** Une seule offre en vedette par utilisateur. */
    private function ensureSingleFeatured(ServiceOffer $offer): void
    {
        if ($offer->is_featured) {
            ServiceOffer::where('user_id', $offer->user_id)
                ->where('id', '!=', $offer->id)
                ->update(['is_featured' => false]);
        }
    }
}
