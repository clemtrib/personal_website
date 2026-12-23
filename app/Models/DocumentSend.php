<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Historique des courriels envoyés pour un document juridique */
class DocumentSend extends Model
{
    public const KIND_DOCUMENT = 'document';
    public const KIND_SIGNATURE_REQUEST = 'signature_request';
    public const KIND_SIGNED_COPY = 'signed_copy';

    protected $fillable = ['contract_id', 'user_id', 'kind', 'to', 'cc', 'subject'];

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }
}
