<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\User;
use Illuminate\Support\Facades\Log;
use Stripe\PaymentLink;
use Stripe\StripeClient;

/**
 * Génère les Stripe Payment Links des factures, avec la clé Stripe du freelance propriétaire.
 */
class StripePaymentLinkService
{
    public const KIND_FULL    = 'full';
    public const KIND_BALANCE = 'balance';

    /**
     * Crée un lien de paiement pour un montant donné. Retourne null si l'utilisateur
     * n'a pas configuré Stripe ou en cas d'erreur (non critique).
     */
    public function create(Bill $bill, float $amount, string $kind = self::KIND_FULL): ?PaymentLink
    {
        $stripe = $this->clientFor($bill);
        if (!$stripe || $amount <= 0) {
            return null;
        }

        try {
            return $stripe->paymentLinks->create([
                'line_items' => [[
                    'price_data' => [
                        'currency'     => 'cad',
                        'product_data' => [
                            'name' => $kind === self::KIND_BALANCE
                                ? "Facture #{$bill->displayNumber()} — solde restant"
                                : "Facture #{$bill->displayNumber()}",
                        ],
                        'unit_amount'  => (int) round($amount * 100),
                    ],
                    'quantity' => 1,
                ]],
                'metadata' => ['bill_id' => $bill->id, 'kind' => $kind],
                'after_completion' => [
                    'type'     => 'redirect',
                    'redirect' => ['url' => route('bills.paymentConfirm', $bill->hash) . '?session_id={CHECKOUT_SESSION_ID}'],
                ],
                'restrictions' => [
                    'completed_sessions' => ['limit' => 1],
                ],
            ]);
        } catch (\Exception $e) {
            Log::warning("Création du lien Stripe ({$kind}) impossible pour la facture #{$bill->id} : {$e->getMessage()}");
            return null;
        }
    }

    /**
     * Met les liens Stripe en phase avec l'état de paiement de la facture.
     */
    public function syncPaymentLinks(Bill $bill): void
    {
        $bill->refresh();
        $this->syncFullLink($bill);
        $this->syncBalanceLink($bill);
    }

    /**
     * Lien de la facture complète : actif seulement tant qu'aucun paiement n'a été reçu
     * (sinon le client paierait le total en trop). Réactivé si tous les paiements sont supprimés.
     */
    private function syncFullLink(Bill $bill): void
    {
        if (!$bill->stripe_payment_link) {
            return;
        }

        $shouldBeActive = $bill->payment_status === Bill::STATUS_UNPAID && !$bill->is_cancelled;
        if ((bool) $bill->stripe_payment_link_active === $shouldBeActive) {
            return;
        }

        // Factures antérieures au stockage de l'identifiant : on le retrouve via l'URL
        if (!$bill->stripe_payment_link_id) {
            $bill->stripe_payment_link_id = $this->findLinkIdByUrl($bill, $bill->stripe_payment_link);
        }

        if ($bill->stripe_payment_link_id && $this->setActive($bill, $bill->stripe_payment_link_id, $shouldBeActive)) {
            $bill->stripe_payment_link_active = $shouldBeActive;
        }
        $bill->save();
    }

    /**
     * Lien « solde restant » :
     * - payée partiellement : un lien actif pour le reste dû (recréé si le montant a changé) ;
     * - non payée ou payée : aucun lien de solde.
     */
    private function syncBalanceLink(Bill $bill): void
    {
        $due = $bill->payment_status === Bill::STATUS_PARTIAL && !$bill->is_cancelled
            ? max(0, round((float) $bill->total - $bill->amountPaid(), 2))
            : 0.0;

        $current = $bill->stripe_balance_amount !== null ? round((float) $bill->stripe_balance_amount, 2) : null;
        if ($due > 0 && $bill->stripe_balance_payment_link && $current === $due) {
            return; // Lien déjà à jour
        }

        if (!$bill->stripe_balance_payment_link_id && $due <= 0) {
            return; // Rien à faire
        }

        if ($bill->stripe_balance_payment_link_id) {
            $this->setActive($bill, $bill->stripe_balance_payment_link_id, false);
        }
        $bill->stripe_balance_payment_link    = null;
        $bill->stripe_balance_payment_link_id = null;
        $bill->stripe_balance_amount          = null;
        $bill->balance_link_sent_at           = null; // le nouveau lien n'a pas encore été envoyé

        if ($due > 0 && ($link = $this->create($bill, $due, self::KIND_BALANCE))) {
            $bill->stripe_balance_payment_link    = $link->url;
            $bill->stripe_balance_payment_link_id = $link->id;
            $bill->stripe_balance_amount          = $due;
        }

        $bill->save();
    }

    private function setActive(Bill $bill, string $linkId, bool $active): bool
    {
        if (!($stripe = $this->clientFor($bill))) {
            return false;
        }

        try {
            $stripe->paymentLinks->update($linkId, ['active' => $active]);
            return true;
        } catch (\Exception $e) {
            Log::warning("Mise à jour (active=" . ($active ? 'true' : 'false') . ") du lien Stripe {$linkId} impossible (facture #{$bill->id}) : {$e->getMessage()}");
            return false;
        }
    }

    private function findLinkIdByUrl(Bill $bill, string $url): ?string
    {
        if (!($stripe = $this->clientFor($bill))) {
            return null;
        }

        try {
            $checked = 0;
            foreach ($stripe->paymentLinks->all(['limit' => 100])->autoPagingIterator() as $link) {
                if ($link->url === $url) {
                    return $link->id;
                }
                if (++$checked >= 2000) {
                    break;
                }
            }
        } catch (\Exception $e) {
            Log::warning("Recherche du lien Stripe de la facture #{$bill->id} impossible : {$e->getMessage()}");
        }

        return null;
    }

    private function clientFor(Bill $bill): ?StripeClient
    {
        $key = User::find($bill->user_id)?->payment_stripe_secret_key;

        return $key ? new StripeClient($key) : null;
    }
}
