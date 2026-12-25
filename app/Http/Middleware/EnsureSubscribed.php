<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Accès au backoffice selon l'abonnement :
 * - essai, abonnement actif ou paiement en échec (nouvelles tentatives Stripe) : accès complet ;
 * - abonnement suspendu ou terminé, essai expiré : lecture seule (consultation, PDF, exports), aucune modification ;
 * - jamais abonné ni en essai : page de tarification.
 */
class EnsureSubscribed
{
    /** Routes GET qui envoient ou modifient quelque chose : interdites en lecture seule */
    private const UNSAFE_GET_ROUTES = ['bills.sendByMail', 'dashboard.cache', 'dashboard.clearTimeslotsTable'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return redirect()->route('login');
        }

        $access = $user->subscriptionAccess();

        if (in_array($access, [User::ACCESS_FULL, User::ACCESS_PAST_DUE], true)) {
            return $next($request);
        }

        if ($access === User::ACCESS_READ_ONLY) {
            $safe = $request->isMethodSafe() && ! in_array($request->route()?->getName(), self::UNSAFE_GET_ROUTES, true);
            if ($safe) {
                return $next($request);
            }

            return back()->with('error', __('Votre abonnement est inactif : vos données restent consultables et exportables, mais vous ne pouvez plus rien créer ni envoyer.'));
        }

        return redirect()->route('subscription.pricing');
    }
}
