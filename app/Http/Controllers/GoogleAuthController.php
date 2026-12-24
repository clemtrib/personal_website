<?php

namespace App\Http\Controllers;

use Google_Client;
use Google_Service_Calendar;
use Google_Service_Oauth2;
use Illuminate\Auth\Events\Registered;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;
use Illuminate\Http\Request;
use App\Models\Guser;
use App\Models\User;

class GoogleAuthController extends Controller
{
    public function redirect()
    {
        $client = new Google_Client();
        $client->setAuthConfig(storage_path('app/google/credentials.json'));
        $client->addScope(Google_Service_Calendar::CALENDAR);
        $client->addScope('email');
        $client->addScope('profile');
        $client->setAccessType('offline');
        $client->setRedirectUri(config('services.google.redirect_uri'));

        return redirect($client->createAuthUrl());
    }

    /**
     * Redirige vers Google pour la connexion / inscription au CRM (clemtrib).
     * Réutilise le même client OAuth (mêmes credentials, même redirect URI) que
     * la prise de rendez-vous, mais avec des scopes minimaux (pas d'accès Calendar).
     */
    public function crmRedirect()
    {
        abort_unless($this->stripeIsConfigured(), 503);

        $state = Str::random(40);
        Session::put('google_crm_state', $state);

        $client = new Google_Client();
        $client->setAuthConfig(storage_path('app/google/credentials.json'));
        $client->addScope('email');
        $client->addScope('profile');
        $client->setRedirectUri(config('services.google.redirect_uri'));
        $client->setState($state);
        $client->setPrompt('select_account');

        return redirect($client->createAuthUrl());
    }

    public function callback(Request $request)
    {
        $expectedCrmState = Session::pull('google_crm_state');

        if ($expectedCrmState && $request->filled('state') && hash_equals($expectedCrmState, $request->get('state'))) {
            return $this->handleCrmCallback($request);
        }

        $client = new Google_Client();
        $client->setAuthConfig(storage_path('app/google/credentials.json'));
        $client->addScope(Google_Service_Calendar::CALENDAR);
        $client->addScope('email');
        $client->addScope('profile');
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setRedirectUri(config('services.google.redirect_uri'));

        if ($request->has('code')) {
            $token = $client->fetchAccessTokenWithAuthCode($request->get('code'));
            Session::put('google_token', $token);


            // Définir le token sur le client
            $client->setAccessToken($token);

            // Récupérer les infos de l'utilisateur
            $oauth2 = new Google_Service_Oauth2($client);
            $userInfo = $oauth2->userinfo->get();

            $guser = Guser::updateOrCreate(
                ['google_id' => $userInfo->id],
                [
                    'google_id' => $userInfo->id,
                    'google_name' => $userInfo->name,
                    'google_email' => $userInfo->email,
                    'google_picture' => $userInfo->picture,
                    'google_access_token' => json_encode($token),
                    'google_refresh_token' => $token['refresh_token'] ?? null,
                    'google_token_expires_at' => now()->addSeconds($token['expires_in']),
                ]
            );

            Session::put('guser_id', $guser->id);

            return redirect('/#meets');
        }

        return redirect('/')->withErrors('Erreur OAuth');
    }

    private function handleCrmCallback(Request $request)
    {
        if (!$request->has('code')) {
            return redirect()->route('login')->with('error', __('Erreur de connexion avec Google.'));
        }

        $client = new Google_Client();
        $client->setAuthConfig(storage_path('app/google/credentials.json'));
        $client->addScope('email');
        $client->addScope('profile');
        $client->setRedirectUri(config('services.google.redirect_uri'));

        $token = $client->fetchAccessTokenWithAuthCode($request->get('code'));
        $client->setAccessToken($token);

        $oauth2 = new Google_Service_Oauth2($client);
        $userInfo = $oauth2->userinfo->get();

        $user = User::where('google_id', $userInfo->id)->first()
            ?? User::where('email', $userInfo->email)->first();

        if ($user) {
            if (!$user->google_id) {
                $user->google_id = $userInfo->id;
                $user->save();
            }
        } else {
            abort_unless($this->stripeIsConfigured(), 503);

            $user = User::create([
                'name' => $userInfo->name,
                'email' => $userInfo->email,
                'password' => Hash::make(Str::random(40)),
                'google_id' => $userInfo->id,
                'email_verified_at' => now(),
            ]);

            $user->createOrGetStripeCustomer();
            $user->trial_ends_at = now()->addDays(14);
            $user->save();

            event(new Registered($user));
        }

        if ($user->hasTwoFactorEnabled()) {
            return \App\Http\Controllers\Auth\TwoFactorChallengeController::begin($request, $user, false);
        }

        Auth::login($user);

        return to_route('dashboard');
    }
}
