<?php

namespace App\Services;

use App\Models\Bill;
use App\Models\BillPayment;
use App\Models\CreditNote;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;

/**
 * Historique d'une facture : émission, paiements, notes de crédit et radiations, par date, avec le solde
 * après chaque opération. Document interne (il inclut les radiations) : PDF ou CSV, généré à la demande.
 */
class BillHistory
{
    /**
     * @return Collection<int, array{date: string, type: string, reference: string, detail: string, debit: float, credit: float, balance: float}>
     */
    public function entries(Bill $bill): Collection
    {
        $payments = $bill->payments()->orderBy('paid_at')->orderBy('id')->get()->map(fn (BillPayment $p) => [
            'date'      => $p->paid_at?->toDateString() ?? $p->created_at->toDateString(),
            'order'     => $p->created_at?->getTimestamp() ?? 0,
            'type'      => __('Paiement'),
            'reference' => match ($p->method) {
                BillPayment::METHOD_STRIPE  => 'Stripe',
                BillPayment::METHOD_INTERAC => 'Interac',
                default                     => __('Autre'),
            },
            'detail'    => trim(($p->type === BillPayment::TYPE_PARTIAL ? __('Partiel') : __('Complet')).($p->note ? ' — '.$p->note : '')),
            'amount'    => (float) $p->amount,
        ]);

        $notes = $bill->creditNotes()->orderBy('issued_at')->orderBy('id')->get()->map(fn (CreditNote $n) => [
            'date'      => $n->issued_at->toDateString(),
            'order'     => $n->created_at?->getTimestamp() ?? 0,
            'type'      => $n->isWriteOff() ? __('Radiation (interne)') : __('Note de crédit'),
            'reference' => $n->number,
            'detail'    => $n->reason.($n->sent_at ? ' — '.__('envoyée au client le :date', ['date' => $n->sent_at->format('d/m/Y')]) : ''),
            'amount'    => (float) $n->total,
        ]);

        // Relances et envoi du lien du solde : lignes d'information, sans montant (utile pour un dossier de recouvrement)
        $events = collect([
            [$bill->first_reminder_sent_at, __('Première relance envoyée')],
            [$bill->second_reminder_sent_at, __('Deuxième relance envoyée')],
            [$bill->balance_link_sent_at, __('Lien de paiement du solde envoyé')],
        ])->filter(fn ($e) => $e[0])->map(fn ($e) => [
            'date' => $e[0]->toDateString(), 'order' => $e[0]->getTimestamp(), 'type' => __('Relance'),
            'reference' => '', 'detail' => $e[1], 'amount' => 0.0,
        ]);

        $balance = round((float) $bill->total, 2);
        $rows = collect([[
            'date'      => $bill->created_at->toDateString(),
            'type'      => __('Facture'),
            'reference' => '#'.$bill->displayNumber(),
            'detail'    => $bill->sent_at ? __('Envoyée au client le :date', ['date' => $bill->sent_at->format('d/m/Y')]) : ($bill->is_send ? __('Envoyée au client') : __('Non envoyée')),
            'debit'     => $balance,
            'credit'    => 0.0,
            'balance'   => $balance,
        ]]);

        foreach ($payments->concat($notes)->concat($events)->sortBy([['date', 'asc'], ['order', 'asc']]) as $entry) {
            $balance = round($balance - $entry['amount'], 2);
            $rows->push([
                'date'      => $entry['date'],
                'type'      => $entry['type'],
                'reference' => $entry['reference'],
                'detail'    => $entry['detail'],
                'debit'     => 0.0,
                'credit'    => $entry['amount'],
                'balance'   => $balance,
            ]);
        }

        return $rows;
    }

    /** Totaux par nature pour l'en-tête du document */
    public function summary(Bill $bill): array
    {
        $notes = $bill->creditNotes()->get(['kind', 'total']);

        return [
            'total'       => (float) $bill->total,
            'paid'        => $bill->amountPaid(),
            'credited'    => round((float) $notes->where('kind', CreditNote::KIND_CREDIT_NOTE)->sum('total'), 2),
            'written_off' => round((float) $notes->where('kind', CreditNote::KIND_WRITE_OFF)->sum('total'), 2),
            'due'         => $bill->balanceDue(),
        ];
    }

    public function pdf(Bill $bill): string
    {
        return Pdf::loadView('pdf.bill_history', [
            'bill'    => $bill,
            'entries' => $this->entries($bill),
            'summary' => $this->summary($bill),
            'status'  => $this->statusLabel($bill),
        ])->output();
    }

    /** @return array{0: list<string>, 1: list<list<string>>} */
    public function csv(Bill $bill): array
    {
        $money = fn (float $v) => number_format($v, 2, '.', '');
        $rows = $this->entries($bill)->map(fn ($e) => [
            $e['date'], $e['type'], $e['reference'], $e['detail'],
            $e['debit'] ? $money($e['debit']) : '', $e['credit'] ? $money($e['credit']) : '', $money($e['balance']),
        ])->all();

        return [['date', 'operation', 'reference', 'detail', 'debit', 'credit', 'solde'], $rows];
    }

    public function fileName(Bill $bill, string $extension): string
    {
        $str = iconv('UTF-8', 'ASCII//TRANSLIT', str_replace(' ', '', sprintf('historique_facture_%s_%s', $bill->displayNumber(), $bill->customer_name)));

        return preg_replace('/[^a-zA-Z0-9_-]/', '', (string) $str).'.'.$extension;
    }

    public function statusLabel(Bill $bill): string
    {
        if ($bill->is_cancelled) {
            return __('Annulée');
        }

        return match ($bill->payment_status) {
            Bill::STATUS_PAID     => __('Payée'),
            Bill::STATUS_PARTIAL  => __('Payée partiellement'),
            Bill::STATUS_CREDITED => $bill->creditNotes()->where('kind', CreditNote::KIND_CREDIT_NOTE)->exists() ? __('Créditée') : __('Radiée'),
            default               => __('Non payée'),
        };
    }
}
