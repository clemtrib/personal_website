<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use App\Models\User;
use App\Services\Geocoder;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProfileController extends Controller
{
    /**
     * Show the profile settings page (basic info).
     */
    public function edit(Request $request): Response
    {
        $user = $request->user();
        return Inertia::render('settings/Profile', [
            'mustVerifyEmail' => $user instanceof MustVerifyEmail,
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Update name and email.
     */
    public function update(ProfileUpdateRequest $request): RedirectResponse
    {
        $request->user()->fill($request->validated());

        if ($request->user()->isDirty('email')) {
            $request->user()->email_verified_at = null;
        }

        $request->user()->save();

        return to_route('profile.edit');
    }

    /**
     * Show the billing settings page.
     */
    public function editBilling(Request $request): Response
    {
        $user = $request->user();
        return Inertia::render('settings/Billing', [
            'status'                        => $request->session()->get('status'),
            'no_tps'                        => $user->no_tps,
            'no_tvq'                        => $user->no_tvq,
            'neq'                           => $user->neq,
            'billing_name'                  => $user->billing_name,
            'billing_address_line_1'        => $user->billing_address_line_1,
            'billing_address_line_2'        => $user->billing_address_line_2,
            'billing_zip_code'              => $user->billing_zip_code,
            'billing_city'                  => $user->billing_city,
            'billing_province'              => $user->billing_province,
            'billing_country'               => $user->billing_country,
            'billing_phone'                 => $user->billing_phone,
            'billing_website'               => $user->billing_website,
            'billing_logo_url'              => $user->billing_logo ? Storage::disk('public')->url($user->billing_logo) : null,
            'billing_product_name'          => $user->billing_product_name,
            'billing_person_name'           => $user->billing_person_name,
            'billing_payment_instructions'  => $user->billing_payment_instructions,
            'invoice_prefix'                => $user->invoice_prefix,
            // Sans compteur enregistré : suite des factures existantes (dont le numéro est l'ancien id)
            'invoice_next_number'           => $user->invoice_next_number ?: ((int) \App\Models\Bill::where('user_id', $user->id)->max('id') + 1),
            'reminder_delay_1'              => $user->reminder_delay_1,
            'reminder_delay_2'              => $user->reminder_delay_2,
            'reminder_message_fr'           => $user->reminder_message_fr,
            'reminder_message_en'           => $user->reminder_message_en,
        ]);
    }

    /**
     * Update billing information.
     */
    public function updateBilling(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'no_tps' => ['nullable', 'string', 'regex:/^\d{9}\s?RT\d{4}$/i'],
            'no_tvq' => ['nullable', 'string', 'regex:/^\d{10}\s?TQ\d{4}$/i'],
            'neq' => ['nullable', 'regex:/^\d{10}$/'],
            'billing_name' => ['nullable', 'string', 'max:255'],
            'billing_address_line_1' => ['nullable', 'string', 'max:255'],
            'billing_address_line_2' => ['nullable', 'string', 'max:255'],
            'billing_zip_code' => ['nullable', 'string', 'max:10'],
            'billing_city' => ['nullable', 'string', 'max:255'],
            'billing_province' => ['nullable', 'string', 'max:2'],
            'billing_country' => ['nullable', 'string', 'max:2'],
            'billing_phone' => ['nullable', 'string', 'max:50'],
            'billing_website' => ['nullable', 'string', 'max:255'],
            'billing_product_name' => ['nullable', 'string', 'max:255'],
            'billing_person_name' => ['nullable', 'string', 'max:255'],
            'billing_payment_instructions' => ['nullable', 'string'],
            'invoice_prefix'               => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-_\/]+$/'],
            'invoice_next_number'          => ['nullable', 'integer', 'min:1', 'max:99999999'],
            'reminder_delay_1'             => ['nullable', 'integer', 'min:1'],
            'reminder_delay_2'             => ['nullable', 'integer', 'min:1'],
            'reminder_message_fr'          => ['nullable', 'string'],
            'reminder_message_en'          => ['nullable', 'string'],
        ], [
            'no_tps.regex' => __('Le numéro de TPS doit être au format 123456789RT0001.'),
            'no_tvq.regex' => __('Le numéro de TVQ doit être au format 1234567890TQ0001.'),
            'neq.regex' => __('Le NEQ doit comporter 10 chiffres.'),
            'invoice_prefix.regex' => __('Le préfixe ne peut contenir que des lettres, des chiffres et les caractères - _ /.'),
        ]);

        if (! isset($validated['invoice_next_number'])) {
            unset($validated['invoice_next_number']); // compteur inchangé
        }

        $request->user()->fill($validated)->save();

        return to_route('billing.edit');
    }

    public function updateLogo(Request $request): RedirectResponse
    {
        $request->validate([
            'logo' => ['required', 'image', 'mimes:jpeg,png,webp,svg', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->billing_logo) {
            Storage::disk('public')->delete($user->billing_logo);
        }

        $path = $request->file('logo')->store("logos/{$user->id}", 'public');
        $user->billing_logo = $path;
        $user->save();

        return back()->with('status', 'logo-updated');
    }

    public function deleteLogo(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->billing_logo) {
            Storage::disk('public')->delete($user->billing_logo);
            $user->billing_logo = null;
            $user->save();
        }

        return back()->with('status', 'logo-deleted');
    }

    /**
     * Show the freelancer directory settings page.
     */
    public function editFreelancer(Request $request): Response
    {
        $user = $request->user();
        return Inertia::render('settings/Freelancer', [
            'status'               => $request->session()->get('status'),
            'slug'                 => $user->slug,
            'headline'             => $user->headline,
            'bio'                  => $user->bio,
            'freelancer_location'  => $user->freelancer_location,
            'latitude'             => $user->latitude,
            'longitude'            => $user->longitude,
            'show_on_map'          => (bool) $user->show_on_map,
            'profile_visible'      => $user->profile_visible,
            'profile_formation'    => $user->profile_formation,
            'profile_competences'  => $user->profile_competences,
            'profile_experiences'  => $user->profile_experiences,
            'hourly_rate_min'      => $user->hourly_rate_min,
            'profile_photo_url'    => $user->profile_photo ? Storage::disk('public')->url($user->profile_photo) : null,
            'public_email'         => $user->public_email,
            'public_phone'         => $user->public_phone,
            'public_website'       => $user->public_website,
            'public_linkedin'      => $user->public_linkedin,
        ]);
    }

    /**
     * Choix du template de la page publique.
     */
    public function editTemplate(Request $request): Response
    {
        $user = $request->user();

        return Inertia::render('settings/Template', [
            'portfolio_template' => $user->portfolioTemplate(),
            // Page publique du freelance (aperçu du template)
            'profile_url'        => $user->slug && $user->profile_visible ? route('freelancers.show', $user->slug) : null,
        ]);
    }

    /**
     * Template de la page publique (portfolio /me pour l'admin, profil freelance pour tous).
     */
    public function updateTemplate(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'portfolio_template' => ['required', 'string', \Illuminate\Validation\Rule::in(User::PORTFOLIO_TEMPLATES)],
        ]);

        $request->user()->update($validated);
        $this->forgetCacheIfAdmin();

        return back()->with('success', __('Template enregistré.'));
    }

    /**
     * Update freelancer directory information.
     */
    public function updateFreelancer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'slug'                => ['nullable', 'string', 'max:100', 'regex:'.\App\Models\User::SLUG_REGEX, \Illuminate\Validation\Rule::unique('users')->ignore($request->user()->id)],
            'headline'            => ['nullable', 'string', 'max:255'],
            'bio'                 => ['nullable', 'string', 'max:2000'],
            'freelancer_location' => ['nullable', 'string', 'max:255'],
            'latitude'            => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude'           => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'show_on_map'         => ['boolean'],
            'profile_visible'     => ['boolean'],
            'profile_formation'   => ['nullable', 'string'],
            'profile_competences' => ['nullable', 'string'],
            'profile_experiences' => ['nullable', 'string'],
            'hourly_rate_min'     => ['nullable', 'integer', 'min:0'],
            'public_email'        => ['nullable', 'email', 'max:255'],
            'public_phone'        => ['nullable', 'string', 'max:50'],
            'public_website'      => ['nullable', 'url', 'max:255'],
            'public_linkedin'     => ['nullable', 'url', 'max:255'],
        ]);

        $user = $request->user();
        $user->fill($validated);
        $warning = $this->resolveMapPosition($user);
        $user->save();

        return to_route('freelancer.edit')->with($warning ? ['error' => $warning] : []);
    }

    /**
     * Position sur la carte, toujours arrondie (~1 km, niveau ville) :
     *  1. repère placé ou déplacé par le freelance sur l'aperçu → conservé ;
     *  2. ville modifiée, ou position manquante alors que la carte est demandée → géocodage de la ville ;
     *  3. sans ville → aucune position.
     * Retourne un avertissement si la carte est demandée mais la ville introuvable.
     */
    private function resolveMapPosition(User $user): ?string
    {
        if (blank($user->freelancer_location)) {
            $user->forceFill(['latitude' => null, 'longitude' => null]);

            return null;
        }

        $placedByUser = $user->latitude !== null && $user->longitude !== null && $user->isDirty(['latitude', 'longitude']);
        if ($placedByUser) {
            $user->forceFill(['latitude' => Geocoder::round($user->latitude), 'longitude' => Geocoder::round($user->longitude)]);

            return null;
        }

        $missing = $user->latitude === null || $user->longitude === null;
        if (! $user->isDirty('freelancer_location') && ! ($missing && $user->show_on_map)) {
            return null;
        }

        $location = app(Geocoder::class)->locate($user->freelancer_location);
        $user->forceFill(['latitude' => $location['latitude'] ?? null, 'longitude' => $location['longitude'] ?? null]);

        return ! $location && $user->show_on_map
            ? __('Ville introuvable : précisez-la (ex. « Montréal, QC ») pour apparaître sur la carte.')
            : null;
    }

    /**
     * Aperçu : localise une ville pour placer le repère (le freelance peut ensuite le déplacer).
     */
    public function geocode(Request $request): JsonResponse
    {
        $request->validate(['location' => ['required', 'string', 'max:255']]);

        $location = app(Geocoder::class)->locate($request->string('location'));

        return $location
            ? response()->json($location)
            : response()->json(['message' => __('Ville introuvable.')], 422);
    }

    public function updateProfilePhoto(Request $request): RedirectResponse
    {
        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpeg,png,webp', 'max:2048'],
        ]);

        $user = $request->user();

        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
        }

        $path = $request->file('photo')->store("profile_photos/{$user->id}", 'public');
        $user->profile_photo = $path;
        $user->save();

        return back()->with('status', 'photo-updated');
    }

    public function deleteProfilePhoto(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->profile_photo) {
            Storage::disk('public')->delete($user->profile_photo);
            $user->profile_photo = null;
            $user->save();
        }

        return back()->with('status', 'photo-deleted');
    }

    public function editPayment(Request $request): Response
    {
        $user = $request->user();
        return Inertia::render('settings/Payment', [
            'has_payment_stripe_key'  => filled($user->payment_stripe_secret_key),
            'payment_stripe_key_hint' => $user->payment_stripe_secret_key
                ? 'sk_' . substr($user->payment_stripe_secret_key, 3, 4) . '…'
                : null,
        ]);
    }

    public function updatePayment(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'payment_stripe_secret_key' => ['nullable', 'string', 'starts_with:sk_'],
        ]);

        $request->user()->payment_stripe_secret_key = $validated['payment_stripe_secret_key'] ?: null;
        $request->user()->save();

        return back()->with('status', 'payment-updated');
    }

    public function destroyPayment(Request $request): RedirectResponse
    {
        $request->user()->payment_stripe_secret_key = null;
        $request->user()->save();

        return back()->with('status', 'payment-removed');
    }

    /**
     * Export complet du compte (ZIP) : factures et documents PDF, CSV, profil.
     */
    public function export(Request $request, \App\Services\AccountExporter $exporter)
    {
        $path = $exporter->build($request->user());

        return response()->download($path, 'export-compte-'.now()->format('Y-m-d').'.zip', ['Content-Type' => 'application/zip'])
            ->deleteFileAfterSend();
    }

    /**
     * Delete the user's profile.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        // Suppression douce : pièces comptables conservées (User::RETENTION_YEARS), identifiants effacés
        $user->closeAccount();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
