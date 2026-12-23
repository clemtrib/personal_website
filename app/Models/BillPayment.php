<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillPayment extends Model
{
    public const METHOD_STRIPE  = 'stripe';
    public const METHOD_INTERAC = 'interac';
    public const METHOD_OTHER   = 'other';
    public const METHODS = [self::METHOD_STRIPE, self::METHOD_INTERAC, self::METHOD_OTHER];

    public const TYPE_FULL    = 'full';
    public const TYPE_PARTIAL = 'partial';
    public const TYPES = [self::TYPE_FULL, self::TYPE_PARTIAL];

    protected $fillable = [
        'user_id',
        'bill_id',
        'amount',
        'paid_at',
        'method',
        'type',
        'stripe_session_id',
        'stripe_payment_intent_id',
        'note',
    ];

    protected function casts(): array
    {
        return [
            'amount'  => 'decimal:2',
            'paid_at' => 'date:Y-m-d',
        ];
    }

    public function bill()
    {
        return $this->belongsTo(Bill::class);
    }
}
