<?php

namespace App\Models;

use App\Models\BillDetail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;

class Bill extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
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
        'is_send',
        'is_cancelled',
        'stripe_payment_link',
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
                ? sprintf(
                    'Date : %s (période du %s au %s)',
                    $this->created_at->format('d/m/Y'),
                    $this->start_date->format('d/m/Y'),
                    $this->end_date->format('d/m/Y')
                )
                : sprintf(
                    'Date : %s',
                    $this->created_at->format('d/m/Y')
                )
        );
    }
}
