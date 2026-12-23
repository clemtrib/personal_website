<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Clause personnelle de la bibliothèque d'un utilisateur (les clauses génériques sont dans App\Support\ContractClauses). */
class ContractClause extends Model
{
    protected $fillable = ['user_id', 'type', 'title', 'body', 'order'];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
