<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class OnboardingController extends Controller
{
    public function show(Request $request): Response
    {
        $user = $request->user();

        $hasCustomer = Customer::where('user_id', $user->id)->exists();

        $step = 1;
        if ($user->billing_name) $step = 2;
        if ($user->billing_name && $hasCustomer) $step = 3;
        if ($user->billing_name && $hasCustomer && $user->slug) $step = 4;

        return Inertia::render('Onboarding', [
            'step'             => $step,
            'billing_name'     => $user->billing_name,
            'billing_city'     => $user->billing_city,
            'billing_province' => $user->billing_province ?? 'QC',
            'no_tps'           => $user->no_tps,
            'no_tvq'           => $user->no_tvq,
            'slug'             => $user->slug,
            'headline'         => $user->headline,
            'profile_visible'  => $user->profile_visible ?? false,
        ]);
    }

    public function saveBilling(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'billing_name' => 'required|string|max:255',
            'billing_address_line_1' => 'nullable|string|max:255',
            'billing_address_line_2' => 'nullable|string|max:255',
            'billing_city' => 'required|string|max:255',
            'billing_province' => 'required|string|max:2',
            'billing_zip_code' => 'nullable|string|max:10',
            'no_tps' => 'nullable|string|max:50',
            'no_tvq' => 'nullable|string|max:50',
        ]);

        $request->user()->fill($validated)->save();

        return to_route('onboarding');
    }

    public function saveCustomer(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'company' => 'nullable|string|max:255',
            'email' => 'nullable|email|max:255',
        ]);

        Customer::create([
            ...$validated,
            'user_id' => $request->user()->id,
        ]);

        return to_route('onboarding');
    }

    public function saveProfile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'slug'            => ['nullable', 'string', 'max:100', 'regex:'.\App\Models\User::SLUG_REGEX, \Illuminate\Validation\Rule::unique('users')->ignore($request->user()->id)],
            'headline'        => ['nullable', 'string', 'max:255'],
            'profile_visible' => ['boolean'],
        ]);

        $request->user()->fill($validated)->save();

        return to_route('onboarding');
    }

    public function complete(Request $request): RedirectResponse
    {
        $request->user()->update(['onboarding_completed_at' => now()]);

        return to_route('dashboard');
    }
}
