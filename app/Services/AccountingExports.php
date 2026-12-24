<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Exports comptables CSV d'un utilisateur sur une période (écran /dashboard/exports).
 * Factures et taxes : date de facture, factures annulées exclues. Paiements : date d'encaissement.
 * Chaque export retourne [en-tête, lignes] pour App\Support\Csv.
 */
class AccountingExports
{
    public const TYPES = ['bills', 'payments', 'taxes', 'customers'];

    /** Nom du fichier (sans période pour les clients, qui ne sont pas filtrés) */
    public function fileName(string $type, Carbon $from, Carbon $to): string
    {
        $base = ['bills' => 'factures', 'payments' => 'paiements', 'taxes' => 'taxes-tps-tvq', 'customers' => 'clients'][$type];

        return $type === 'customers'
            ? $base.'-'.now()->toDateString().'.csv'
            : $base.'_'.$from->toDateString().'_'.$to->toDateString().'.csv';
    }

    /** @return array{0: list<string>, 1: list<array<int, mixed>>} */
    public function build(string $type, User $user, Carbon $from, Carbon $to): array
    {
        return match ($type) {
            'bills'     => $this->bills($user, $from, $to),
            'payments'  => $this->payments($user, $from, $to),
            'taxes'     => $this->taxes($user, $from, $to),
            'customers' => $this->customers($user),
        };
    }

    /** Aperçu affiché sur l'écran pour la période choisie */
    public function summary(User $user, Carbon $from, Carbon $to): array
    {
        $bills = $this->billsQuery($user, $from, $to)->get(['subtotal', 'tps', 'tvq', 'total']);
        $payments = $this->paymentsQuery($user, $from, $to);

        return [
            'bills'     => ['count' => $bills->count(), 'amount' => round((float) $bills->sum('subtotal'), 2)],
            'payments'  => ['count' => (clone $payments)->count(), 'amount' => round((float) $payments->sum('amount'), 2)],
            'taxes'     => ['tps' => round((float) $bills->sum('tps'), 2), 'tvq' => round((float) $bills->sum('tvq'), 2)],
            'customers' => ['count' => Customer::where('user_id', $user->id)->count()],
        ];
    }

    /** Années ayant au moins une facture (raccourcis de période) */
    public function years(User $user): array
    {
        return Bill::where('user_id', $user->id)
            ->pluck('created_at')
            ->map(fn ($date) => (int) Carbon::parse($date)->format('Y'))
            ->push((int) now()->format('Y'))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();
    }

    private function bills(User $user, Carbon $from, Carbon $to): array
    {
        $rows = $this->billsQuery($user, $from, $to)
            ->withSum('payments', 'amount')
            ->orderBy('created_at')
            ->get()
            ->map(function (Bill $bill) {
                $received = (float) ($bill->payments_sum_amount ?? 0);

                return [
                    $bill->displayNumber(),
                    $bill->created_at->toDateString(),
                    $bill->start_date?->toDateString(),
                    $bill->end_date?->toDateString(),
                    $bill->customer_name,
                    $bill->customer_company,
                    $this->money($bill->subtotal),
                    $this->money($bill->tps),
                    $this->money($bill->tvq),
                    $this->money($bill->total),
                    $this->money($received),
                    $this->money(max(0, (float) $bill->total - $received)),
                    $this->status($bill->payment_status),
                    $bill->is_send ? __('Oui') : __('Non'),
                ];
            })
            ->all();

        return [['numero', 'date', 'periode_debut', 'periode_fin', 'client', 'entreprise', 'sous_total', 'tps', 'tvq', 'total', 'montant_recu', 'solde', 'statut', 'envoyee'], $rows];
    }

    private function payments(User $user, Carbon $from, Carbon $to): array
    {
        $rows = $this->paymentsQuery($user, $from, $to)
            ->with('bill:id,number,customer_name,customer_company')
            ->orderBy('paid_at')
            ->get()
            ->map(fn (BillPayment $payment) => [
                $payment->paid_at?->toDateString(),
                $payment->bill?->displayNumber(),
                $payment->bill?->customer_name,
                $payment->bill?->customer_company,
                $this->money($payment->amount),
                match ($payment->method) {
                    BillPayment::METHOD_STRIPE  => 'Stripe',
                    BillPayment::METHOD_INTERAC => 'Interac',
                    default                     => __('Autre'),
                },
                $payment->type === BillPayment::TYPE_PARTIAL ? __('Partiel') : __('Complet'),
                $payment->note,
            ])
            ->all();

        return [['date', 'facture', 'client', 'entreprise', 'montant', 'mode', 'type', 'note'], $rows];
    }

    /** Récapitulatif mensuel des taxes perçues (date de facture), avec une ligne de total */
    private function taxes(User $user, Carbon $from, Carbon $to): array
    {
        $bills = $this->billsQuery($user, $from, $to)->orderBy('created_at')->get(['subtotal', 'tps', 'tvq', 'total', 'created_at']);

        $line = fn (string $label, $group) => [
            $label,
            $group->count(),
            $this->money($group->sum('subtotal')),
            $this->money($group->sum('tps')),
            $this->money($group->sum('tvq')),
            $this->money($group->sum('total')),
        ];

        $rows = $bills->groupBy(fn (Bill $bill) => $bill->created_at->format('Y-m'))
            ->map(fn ($group, $month) => $line($month, $group))
            ->values()
            ->push($line(__('Total'), $bills))
            ->all();

        return [['mois', 'factures', 'sous_total', 'tps', 'tvq', 'total'], $rows];
    }

    private function customers(User $user): array
    {
        $rows = Customer::where('user_id', $user->id)->orderBy('name')->get()
            ->map(fn (Customer $c) => [
                $c->name, $c->company, $c->email, $c->emails_cc, $c->address_line_1, $c->address_line_2,
                $c->zip_code, $c->city, $c->province, $c->country, $c->neq, $c->communication_language,
            ])
            ->all();

        return [['nom', 'entreprise', 'courriel', 'courriels_cc', 'adresse_1', 'adresse_2', 'code_postal', 'ville', 'province', 'pays', 'neq', 'langue'], $rows];
    }

    private function billsQuery(User $user, Carbon $from, Carbon $to): Builder
    {
        return Bill::query()
            ->where('user_id', $user->id)
            ->where('is_cancelled', 0)
            ->whereBetween('created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);
    }

    private function paymentsQuery(User $user, Carbon $from, Carbon $to): Builder
    {
        return BillPayment::query()
            ->where('user_id', $user->id)
            ->whereBetween('paid_at', [$from->toDateString(), $to->toDateString()]);
    }

    private function status(?string $status): string
    {
        return match ($status) {
            Bill::STATUS_PAID    => __('Payée'),
            Bill::STATUS_PARTIAL => __('Payée partiellement'),
            default              => __('En attente'),
        };
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
