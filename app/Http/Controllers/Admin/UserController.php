<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index()
    {
        $users = User::orderBy('created_at', 'desc')
            ->get(['id', 'name', 'email', 'is_admin', 'trial_ends_at', 'onboarding_completed_at', 'created_at'])
            ->map(fn($u) => [
                'id'                      => $u->id,
                'name'                    => $u->name,
                'email'                   => $u->email,
                'is_admin'                => $u->is_admin,
                'on_trial'                => $u->onGenericTrial(),
                'subscribed'              => $u->subscribed('default'),
                'trial_ends_at'           => $u->trial_ends_at?->format('Y-m-d'),
                'onboarding_completed_at' => $u->onboarding_completed_at?->format('Y-m-d'),
                'created_at'              => $u->created_at->format('Y-m-d'),
                'has_stripe'              => filled($u->payment_stripe_secret_key),
            ]);

        return Inertia::render('admin/Users', ['users' => $users]);
    }

    public function editPayment(User $user)
    {
        return Inertia::render('admin/UserPayment', [
            'user'                     => $user->only('id', 'name', 'email'),
            'has_payment_stripe_key'   => filled($user->payment_stripe_secret_key),
            'payment_stripe_key_hint'  => $user->payment_stripe_secret_key
                ? 'sk_' . substr($user->payment_stripe_secret_key, 3, 4) . '…'
                : null,
        ]);
    }

    public function updatePayment(Request $request, User $user)
    {
        $validated = $request->validate([
            'payment_stripe_secret_key' => ['nullable', 'string', 'starts_with:sk_'],
        ]);

        $user->payment_stripe_secret_key = $validated['payment_stripe_secret_key'] ?: null;
        $user->save();

        return back()->with('status', 'payment-updated');
    }

    public function destroyPayment(User $user)
    {
        $user->payment_stripe_secret_key = null;
        $user->save();

        return back()->with('status', 'payment-removed');
    }
}
