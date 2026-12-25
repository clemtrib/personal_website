<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\CreditNote;
use App\Models\Customer;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Carbon;

/**
 * Exports comptables CSV d'un utilisateur sur une période (écran /dashboard/exports).
 * Factures et taxes : date de facture, factures annulées exclues ; notes de crédit : date d'émission
 * (déduites des taxes du mois où elles sont émises). Paiements : date d'encaissement.
 * Chaque export retourne [en-tête, lignes] pour App\Support\Csv.
 */
class AccountingExports
{
    public const TYPES = ['bills', 'credit_notes', 'payments', 'taxes', 'customers'];

    /** Nom du fichier (sans période pour les clients, qui ne sont pas filtrés) */
    public function fileName(string $type, Carbon $from, Carbon $to): string
    {
        $base = ['bills' => 'factures', 'credit_notes' => 'notes-de-credit', 'payments' => 'paiements', 'taxes' => 'taxes-tps-tvq', 'customers' => 'clients'][$type];

        return $type === 'customers'
            ? $base.'-'.now()->toDateString().'.csv'
            : $base.'_'.$from->toDateString().'_'.$to->toDateString().'.csv';
    }

    /** @return array{0: list<string>, 1: list<array<int, mixed>>} */
    public function build(string $type, User $user, Carbon $from, Carbon $to): array
    {
        return match ($type) {
            'bills'     => $this->bills($user, $from, $to),
            'credit_notes' => $this->creditNotes($user, $from, $to),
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
        $notes = $this->creditNotesQuery($user, $from, $to)->get(['subtotal', 'tps', 'tvq', 'total']);

        return [
            'bills'     => ['count' => $bills->count(), 'amount' => round((float) $bills->sum('subtotal'), 2)],
            'credit_notes' => ['count' => $notes->count(), 'amount' => round((float) $notes->sum('total'), 2)],
            'payments'  => ['count' => (clone $payments)->count(), 'amount' => round((float) $payments->sum('amount'), 2)],
            'taxes'     => ['tps' => round((float) $bills->sum('tps') - (float) $notes->sum('tps'), 2), 'tvq' => round((float) $bills->sum('tvq') - (float) $notes->sum('tvq'), 2)],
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
            ->withSum(['creditNotes as credited_total' => fn ($q) => $q->where('kind', CreditNote::KIND_CREDIT_NOTE)], 'total')
            ->withSum(['creditNotes as written_off_total' => fn ($q) => $q->where('kind', CreditNote::KIND_WRITE_OFF)], 'total')
            ->orderBy('created_at')
            ->get()
            ->map(function (Bill $bill) {
                $received = (float) ($bill->payments_sum_amount ?? 0);
                $credited = (float) ($bill->credited_total ?? 0);
                $writtenOff = (float) ($bill->written_off_total ?? 0);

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
                    $this->money($credited),
                    $this->money($writtenOff),
                    $this->money($received),
                    $this->money(max(0, (float) $bill->total - $credited - $writtenOff - $received)),
                    $bill->payment_status === Bill::STATUS_CREDITED && $credited == 0 && $writtenOff > 0 ? __('Radiée') : $this->status($bill->payment_status),
                    $bill->is_send ? __('Oui') : __('Non'),
                ];
            })
            ->all();

        return [['numero', 'date', 'periode_debut', 'periode_fin', 'client', 'entreprise', 'sous_total', 'tps', 'tvq', 'total', 'notes_credit', 'radiations', 'montant_recu', 'solde', 'statut', 'envoyee'], $rows];
    }

    private function creditNotes(User $user, Carbon $from, Carbon $to): array
    {
        $rows = $this->creditNotesQuery($user, $from, $to)
            ->with('bill:id,number,customer_name,customer_company')
            ->orderBy('issued_at')->orderBy('sequence')
            ->get()
            ->map(fn (CreditNote $note) => [
                $note->number,
                $note->isWriteOff() ? __('Radiation') : __('Note de crédit'),
                $note->issued_at->toDateString(),
                $note->bill?->displayNumber(),
                $note->bill?->customer_name,
                $note->bill?->customer_company,
                $this->money($note->subtotal),
                $this->money($note->tps),
                $this->money($note->tvq),
                $this->money($note->total),
                $note->reason,
            ])
            ->all();

        return [['numero', 'type', 'date', 'facture', 'client', 'entreprise', 'sous_total', 'tps', 'tvq', 'total', 'motif'], $rows];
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

    /**
     * Récapitulatif mensuel des taxes : factures (date de facture) moins notes de crédit et radiations (date d'émission ;
     * pour une radiation, c'est la période où l'ajustement de taxes sur créance irrécouvrable peut être réclamé),
     * avec une ligne de total. Les montants sont nets.
     */
    private function taxes(User $user, Carbon $from, Carbon $to): array
    {
        $bills = $this->billsQuery($user, $from, $to)->get(['subtotal', 'tps', 'tvq', 'total', 'created_at'])
            ->map(fn (Bill $b) => ['month' => $b->created_at->format('Y-m'), 'sign' => 1, 'subtotal' => $b->subtotal, 'tps' => $b->tps, 'tvq' => $b->tvq, 'total' => $b->total]);
        $notes = $this->creditNotesQuery($user, $from, $to)->get(['kind', 'subtotal', 'tps', 'tvq', 'total', 'issued_at'])
            ->map(fn (CreditNote $n) => ['month' => $n->issued_at->format('Y-m'), 'sign' => -1, 'kind' => $n->kind, 'subtotal' => $n->subtotal, 'tps' => $n->tps, 'tvq' => $n->tvq, 'total' => $n->total]);
        $entries = $bills->concat($notes);

        $sum = fn ($group, string $key) => $group->sum(fn ($e) => $e['sign'] * (float) $e[$key]);
        $line = fn (string $label, $group) => [
            $label,
            $group->where('sign', 1)->count(),
            $group->where('sign', -1)->where('kind', CreditNote::KIND_CREDIT_NOTE)->count(),
            $group->where('sign', -1)->where('kind', CreditNote::KIND_WRITE_OFF)->count(),
            $this->money($sum($group, 'subtotal')),
            $this->money($sum($group, 'tps')),
            $this->money($sum($group, 'tvq')),
            $this->money($sum($group, 'total')),
        ];

        $rows = $entries->groupBy('month')->sortKeys()
            ->map(fn ($group, $month) => $line($month, $group))
            ->values()
            ->push($line(__('Total'), $entries))
            ->all();

        return [['mois', 'factures', 'notes_credit', 'radiations', 'sous_total', 'tps', 'tvq', 'total'], $rows];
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

    /** Notes de crédit et radiations émises sur la période (factures annulées exclues) */
    private function creditNotesQuery(User $user, Carbon $from, Carbon $to): Builder
    {
        return CreditNote::query()
            ->where('user_id', $user->id)
            ->whereHas('bill', fn ($q) => $q->where('is_cancelled', 0))
            ->whereBetween('issued_at', [$from->toDateString(), $to->toDateString()]);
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
            Bill::STATUS_CREDITED => __('Créditée'),
            default              => __('En attente'),
        };
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 2, '.', '');
    }
}
