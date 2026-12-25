<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Note de crédit : réduit le montant dû d'une facture émise sans la modifier.
 * Émise une fois pour toutes (ni modifiable ni supprimable) ; son total s'impute sur le solde de la facture.
 *
 * Radiation de créance (kind = write_off) : même mécanique, mais écriture interne jamais envoyée au client
 * (entente, jugement, créance irrécouvrable). Numérotation séparée (RAD-0001) ; taxes réparties au prorata de la facture.
 */
class CreditNote extends Model
{
    public const KIND_CREDIT_NOTE = 'credit_note';
    public const KIND_WRITE_OFF = 'write_off';

    public const PREFIX = 'NC-';
    public const WRITE_OFF_PREFIX = 'RAD-';

    /** Taux appliqués quand la facture d'origine portait les taxes (mêmes taux que BillController::store) */
    public const TPS_RATE = 0.05;
    public const TVQ_RATE = 0.09975;

    protected $fillable = ['user_id', 'bill_id', 'kind', 'sequence', 'number', 'hash', 'locale', 'issued_at', 'reason', 'lines', 'subtotal', 'tps', 'tvq', 'total', 'sent_at'];

    protected $hidden = ['hash'];

    protected function casts(): array
    {
        return [
            'issued_at' => 'date:Y-m-d',
            'sent_at'   => 'datetime',
            'lines'     => 'array',
            'subtotal'  => 'decimal:2',
            'tps'       => 'decimal:2',
            'tvq'       => 'decimal:2',
            'total'     => 'decimal:2',
        ];
    }

    public function bill(): BelongsTo
    {
        return $this->belongsTo(Bill::class);
    }

    public function isWriteOff(): bool
    {
        return $this->kind === self::KIND_WRITE_OFF;
    }

    /**
     * Radie une partie du reste dû (montant taxes comprises). Écriture interne, jamais envoyée au client.
     * Sous-total, TPS et TVQ sont répartis selon les proportions de la facture (le dernier cent sur la TVQ),
     * pour permettre l'ajustement des taxes sur créance irrécouvrable.
     */
    public static function writeOff(Bill $bill, float $amount, string $reason, ?string $issuedAt = null): self
    {
        $amount = round($amount, 2);
        $total = (float) $bill->total;
        $taxed = $bill->tps !== null && $bill->tvq !== null && $total > 0;
        $subtotal = $taxed ? round($amount * (float) $bill->subtotal / $total, 2) : $amount;
        $tps = $taxed ? round($amount * (float) $bill->tps / $total, 2) : null;
        $tvq = $taxed ? round($amount - $subtotal - $tps, 2) : null;

        return self::record($bill, self::KIND_WRITE_OFF, [['label' => __('Radiation de créance'), 'quantity' => 1, 'rate' => $subtotal]], $subtotal, $tps, $tvq, $reason, $issuedAt);
    }

    /**
     * Émet une note de crédit sur la facture : numéro réservé sous verrou, taxes calculées comme sur la facture
     * d'origine, plafond = montant encore créditable. Met à jour le statut et les liens de paiement de la facture.
     *
     * @param  list<array{label: string, quantity: float|int|string, rate: float|int|string}>  $lines
     */
    public static function issue(Bill $bill, array $lines, string $reason, ?string $issuedAt = null): self
    {
        $lines = array_values(array_map(fn ($l) => [
            'label'    => trim((string) $l['label']),
            'quantity' => round((float) $l['quantity'], 2),
            'rate'     => round((float) $l['rate'], 2),
        ], $lines));
        $subtotal = round(collect($lines)->sum(fn ($l) => $l['quantity'] * $l['rate']), 2);
        $taxed = $bill->tps !== null && $bill->tvq !== null;
        $tps = $taxed ? round($subtotal * self::TPS_RATE, 2) : null;
        $tvq = $taxed ? round($subtotal * self::TVQ_RATE, 2) : null;

        return self::record($bill, self::KIND_CREDIT_NOTE, $lines, $subtotal, $tps, $tvq, $reason, $issuedAt);
    }

    /** Enregistre l'écriture sous verrou (facture et numérotation), plafonnée au reste dû, puis met à jour le statut de la facture */
    private static function record(Bill $bill, string $kind, array $lines, float $subtotal, ?float $tps, ?float $tvq, string $reason, ?string $issuedAt): self
    {
        return DB::transaction(function () use ($bill, $kind, $lines, $subtotal, $tps, $tvq, $reason, $issuedAt) {
            $bill = Bill::whereKey($bill->id)->lockForUpdate()->firstOrFail();
            $total = round($subtotal + ($tps ?? 0) + ($tvq ?? 0), 2);

            if ($subtotal <= 0) {
                throw new \DomainException(__('Le montant doit être positif.'));
            }
            if ($total > $bill->creditableAmount() + 0.005) {
                throw new \DomainException(__('Le montant dépasse le reste dû de la facture (:amount).', ['amount' => number_format($bill->creditableAmount(), 2, ',', ' ').' $']));
            }

            $sequence = (int) static::where('user_id', $bill->user_id)->where('kind', $kind)->lockForUpdate()->max('sequence') + 1;
            $prefix = $kind === self::KIND_WRITE_OFF ? self::WRITE_OFF_PREFIX : self::PREFIX;

            $note = static::create([
                'user_id'   => $bill->user_id,
                'bill_id'   => $bill->id,
                'kind'      => $kind,
                'sequence'  => $sequence,
                'number'    => $prefix.str_pad((string) $sequence, 4, '0', STR_PAD_LEFT),
                'hash'      => Str::random(64),
                'locale'    => $bill->locale,
                'issued_at' => $issuedAt ?? now()->toDateString(),
                'reason'    => trim($reason),
                'lines'     => $lines,
                'subtotal'  => $subtotal,
                'tps'       => $tps,
                'tvq'       => $tvq,
                'total'     => $total,
            ]);

            $bill->refreshPaymentStatus();

            return $note;
        });
    }
}
