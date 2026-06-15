<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\ProfileUpdateRequest;
use Illuminate\Contracts\Auth\MustVerifyEmail;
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
            'status' => $request->session()->get('status'),
            'no_tps' => $user->no_tps,
            'no_tvq' => $user->no_tvq,
            'billing_name' => $user->billing_name,
            'billing_address_line_1' => $user->billing_address_line_1,
            'billing_address_line_2' => $user->billing_address_line_2,
            'billing_zip_code' => $user->billing_zip_code,
            'billing_city' => $user->billing_city,
            'billing_province' => $user->billing_province,
            'billing_country' => $user->billing_country,
            'billing_phone' => $user->billing_phone,
            'billing_website' => $user->billing_website,
            'billing_logo_url' => $user->billing_logo ? Storage::disk('public')->url($user->billing_logo) : null,
            'billing_product_name' => $user->billing_product_name,
        ]);
    }

    /**
     * Update billing information.
     */
    public function updateBilling(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'no_tps' => ['nullable', 'string', 'max:50'],
            'no_tvq' => ['nullable', 'string', 'max:50'],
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
        ]);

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
            'status' => $request->session()->get('status'),
            'slug' => $user->slug,
            'headline' => $user->headline,
            'bio' => $user->bio,
            'freelancer_location' => $user->freelancer_location,
            'profile_visible' => $user->profile_visible,
        ]);
    }

    /**
     * Update freelancer directory information.
     */
    public function updateFreelancer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'slug' => ['nullable', 'string', 'max:100', 'alpha_dash', \Illuminate\Validation\Rule::unique('users')->ignore($request->user()->id)],
            'headline' => ['nullable', 'string', 'max:255'],
            'bio' => ['nullable', 'string', 'max:2000'],
            'freelancer_location' => ['nullable', 'string', 'max:255'],
            'profile_visible' => ['boolean'],
        ]);

        $request->user()->fill($validated)->save();

        return to_route('freelancer.edit');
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
     * Delete the user's profile.
     */
    public function destroy(Request $request): RedirectResponse
    {
        $request->validate([
            'password' => ['required', 'current_password'],
        ]);

        $user = $request->user();

        Auth::logout();

        $user->delete();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/');
    }
}
