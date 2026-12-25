<?php

namespace App\Models;

use App\Models\BillDetail;
use App\Services\Locales;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Support\Facades\DB;

class Bill extends Model
{
    use HasFactory;

    public const STATUS_UNPAID  = 'unpaid';
    public const STATUS_PARTIAL = 'partial';
    public const STATUS_PAID    = 'paid';
    /** Entièrement annulée par des notes de crédit (réglée sans paiement) */
    public const STATUS_CREDITED = 'credited';

    protected static function booted(): void
    {
        // Langue de la facture figée à la création : langue de communication du client.
        // Le PDF est toujours rendu dans cette langue (une facture émise n'est jamais modifiée).
        static::creating(function (Bill $bill) {
            if (!$bill->locale) {
                $customerLanguage = $bill->customer_id
                    ? Customer::whereKey($bill->customer_id)->value('communication_language')
                    : null;
                $bill->locale = app(Locales::class)->communicationCode($customerLanguage);
            }

            if (!$bill->number && $bill->user_id) {
                $bill->number = static::reserveNumber((int) $bill->user_id);
            }
        });
    }

    /**
     * Réserve le prochain numéro de facture de l'utilisateur (préfixe + compteur).
     * Le compteur est incrémenté sous verrou : deux créations simultanées n'obtiennent jamais le même numéro.
     * Sans compteur (comptes antérieurs à la numérotation), la suite reprend après les factures existantes,
     * dont le numéro est leur ancien id.
     */
    public static function reserveNumber(int $userId): string
    {
        return DB::transaction(function () use ($userId) {
            $user = User::whereKey($userId)->lockForUpdate()->first(['id', 'invoice_prefix', 'invoice_next_number']);
            $prefix = (string) ($user?->invoice_prefix ?? '');
            $next = (int) ($user?->invoice_next_number ?: ((int) static::where('user_id', $userId)->max('id') + 1));

            // Un préfixe ou un compteur modifié ne doit jamais redonner un numéro déjà attribué
            while (static::where('user_id', $userId)->where('number', $prefix.$next)->exists()) {
                $next++;
            }

            User::whereKey($userId)->update(['invoice_next_number' => $next + 1]);

            return $prefix.$next;
        });
    }

    /** Numéro affiché (PDF, courriels, liste) ; repli sur l'id pour une facture sans numéro. */
    public function displayNumber(): string
    {
        return (string) ($this->number ?: $this->id);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'locale',
        'start_date',
        'end_date',
        'hash',
        'provider_name',
        'provider_person_name',
        'provider_address_line_1',
        'provider_address_line_2',
        'provider_zip_code',
        'provider_city',
        'provider_province',
        'provider_country',
        'provider_phone',
        'provider_mail',
        'provider_website',
        'provider_logo',
        'payment_instructions',
        'customer_name',
        'customer_company',
        'customer_address_line_1',
        'customer_address_line_2',
        'customer_zip_code',
        'customer_city',
        'customer_province',
        'customer_country',
        'subtotal',
        'tps',
        'tvq',
        'total',
        'id_tps',
        'id_tvq',
        'is_paid',
        'payment_status',
        'is_send',
        'is_cancelled',
        'stripe_payment_link',
        'stripe_payment_link_id',
        'stripe_payment_link_active',
        'stripe_balance_payment_link',
        'stripe_balance_payment_link_id',
        'stripe_balance_amount',
        'balance_link_sent_at',
        'stripe_payment_intent_id',
        'sent_at',
        'first_reminder_sent_at',
        'second_reminder_sent_at',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'hash',
        'stripe_balance_payment_link_id',
        'stripe_payment_link_id',
    ];

    /**
     *
     */
    protected $appends = [
        'bill_date_display',
        'is_overdue',
        'reminder_status',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'created_at'              => 'datetime',
            'updated_at'              => 'datetime',
            'start_date'              => 'datetime',
            'end_date'                => 'datetime',
            'sent_at'                 => 'datetime',
            'first_reminder_sent_at'  => 'datetime',
            'second_reminder_sent_at' => 'datetime',
            'balance_link_sent_at'    => 'datetime',
            'stripe_payment_link_active' => 'boolean',
            'is_paid'                 => 'boolean',
            'is_send'                 => 'boolean',
            'is_cancelled'            => 'boolean',
        ];
    }

    /**
     *
     */
    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     *
     */
    public function details()
    {
        return $this->hasMany(BillDetail::class);
    }

    /** Contrats auxquels la facture est rattachée (lien posé depuis le contrat, la facture n'est pas modifiée) */
    public function contracts()
    {
        return $this->belongsToMany(Contract::class, 'contract_bill')->withTimestamps();
    }

    /**
     * Historique des paiements reçus pour cette facture.
     */
    public function payments()
    {
        return $this->hasMany(BillPayment::class)->orderBy('paid_at')->orderBy('id');
    }

    /**
     * Somme déjà encaissée.
     */
    public function amountPaid(): float
    {
        return round((float) ($this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount')), 2);
    }

    /** Notes de crédit émises sur cette facture */
    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class)->orderBy('sequence');
    }

    /** Total des notes de crédit (taxes comprises) */
    public function amountCredited(): float
    {
        return round((float) ($this->relationLoaded('creditNotes') ? $this->creditNotes->sum('total') : $this->creditNotes()->sum('total')), 2);
    }

    /** Montant net dû après notes de crédit (avant paiements) */
    public function netTotal(): float
    {
        return max(0, round((float) $this->total - $this->amountCredited(), 2));
    }

    /** Reste à payer : total − notes de crédit − paiements */
    public function balanceDue(): float
    {
        return max(0, round($this->netTotal() - $this->amountPaid(), 2));
    }

    /**
     * Montant encore créditable : uniquement ce qui reste à payer.
     * Une facture réglée (payée ou entièrement créditée) ne peut plus recevoir de note de crédit.
     */
    public function creditableAmount(): float
    {
        return $this->is_paid ? 0.0 : $this->balanceDue();
    }

    /**
     * Enregistre un paiement et met à jour le statut de la facture.
     */
    public function recordPayment(array $attributes): BillPayment
    {
        return DB::transaction(function () use ($attributes) {
            $payment = $this->payments()->create(array_merge(
                ['user_id' => $this->user_id],
                $attributes,
            ));
            $this->refreshPaymentStatus();

            return $payment;
        });
    }

    /**
     * Enregistre un paiement Stripe de manière idempotente (le webhook et la page
     * de confirmation peuvent tous deux le signaler). Retourne null si déjà historisé.
     */
    public function recordStripePayment(?string $sessionId, ?string $paymentIntentId, int $amountCents): ?BillPayment
    {
        $alreadyRecorded = BillPayment::query()
            ->where('bill_id', $this->id)
            ->where(function ($q) use ($sessionId, $paymentIntentId) {
                $q->when($sessionId, fn($q) => $q->orWhere('stripe_session_id', $sessionId))
                  ->when($paymentIntentId, fn($q) => $q->orWhere('stripe_payment_intent_id', $paymentIntentId));
            })
            ->exists();

        if ($alreadyRecorded || (!$sessionId && !$paymentIntentId)) {
            return null;
        }

        $amount = round($amountCents / 100, 2);
        $isFull = $this->amountPaid() + $amount >= $this->netTotal() - 0.005;

        if ($paymentIntentId) {
            $this->stripe_payment_intent_id = $paymentIntentId;
        }

        return $this->recordPayment([
            'amount'                   => $amount,
            'paid_at'                  => now()->toDateString(),
            'method'                   => BillPayment::METHOD_STRIPE,
            'type'                     => $isFull ? BillPayment::TYPE_FULL : BillPayment::TYPE_PARTIAL,
            'stripe_session_id'        => $sessionId,
            'stripe_payment_intent_id' => $paymentIntentId,
        ]);
    }

    /**
     * Recalcule le statut à partir des paiements et des notes de crédit :
     * - notes de crédit couvrant tout le total => créditée (réglée) ;
     * - paiement « complet » ou paiements couvrant le net dû => payée ;
     * - au moins un paiement ou une note de crédit partielle => partiellement réglée (le solde passe par le lien du solde).
     */
    public function refreshPaymentStatus(): void
    {
        $payments = $this->payments()->get(['type', 'amount']);
        $credited = round((float) $this->creditNotes()->sum('total'), 2); // relu en base, jamais depuis une relation chargée
        $net = round((float) $this->total - $credited, 2);
        $paid = round((float) $payments->sum('amount'), 2);

        $this->payment_status = match (true) {
            $credited > 0 && $net <= 0.005 => self::STATUS_CREDITED,
            $payments->contains('type', BillPayment::TYPE_FULL), $payments->isNotEmpty() && $paid >= $net - 0.005 => self::STATUS_PAID,
            $payments->isNotEmpty() || $credited > 0 => self::STATUS_PARTIAL,
            default => self::STATUS_UNPAID,
        };
        $this->is_paid = in_array($this->payment_status, [self::STATUS_PAID, self::STATUS_CREDITED], true);
        $this->save();
    }

    /**
     * Retourne le statut de relance : none, first_sent ou second_sent.
     */
    protected function reminderStatus(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->second_reminder_sent_at ? 'second_sent'
                : ($this->first_reminder_sent_at ? 'first_sent'
                : 'none')
        );
    }

    /**
     * Accesseur qui vérifie si la facture est en retard de paiement
     * (45 jours écoulés, non payée et non annulée)
     */
    protected function isOverdue(): Attribute
    {
        return Attribute::make(
            get: fn() => now()->gte($this->created_at->addDays(45))
                && $this->is_paid === false
                && $this->is_cancelled === false
        );
    }

    /**
     * Accesseur qui retourne la période et la date de facturation
     *
     */
    protected function billDateDisplay(): Attribute
    {
        return Attribute::make(
            get: fn() => $this->start_date && $this->end_date
                ? __('Date : :date (période du :start au :end)', [
                    'date'  => $this->created_at->format('d/m/Y'),
                    'start' => $this->start_date->format('d/m/Y'),
                    'end'   => $this->end_date->format('d/m/Y'),
                ])
                : __('Date : :date', ['date' => $this->created_at->format('d/m/Y')])
        );
    }
}
