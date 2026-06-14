<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CustomerRate extends Model
{
    protected $fillable = ['user_id', 'customer_id', 'rate', 'effective_date'];

    protected function casts(): array
    {
        return [
            'effective_date' => 'date',
            'rate' => 'decimal:2',
        ];
    }

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }
}
