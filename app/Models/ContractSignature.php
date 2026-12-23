<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Signataire d'un contrat (prestataire ou client) et trace d'audit de sa signature électronique.
 *
 * Le jeton du lien de signature n'est jamais stocké en clair (empreinte SHA-256), le code de vérification
 * est haché. À la signature : nom saisi, image tracée (facultative), date, IP, navigateur et empreinte
 * du PDF original signé.
 */
class ContractSignature extends Model
{
    public const ROLE_PROVIDER = 'provider';
    public const ROLE_CUSTOMER = 'customer';

    public const OTP_MAX_ATTEMPTS = 5;
    public const OTP_TTL_MINUTES = 15;
    public const TOKEN_TTL_DAYS = 30;

    protected $fillable = [
        'contract_id', 'role', 'name', 'email', 'token_hash', 'token_expires_at', 'otp_hash', 'otp_expires_at', 'otp_attempts',
        'email_verified_at', 'signed_at', 'signed_name', 'signature_image', 'ip', 'user_agent', 'document_sha256', 'cancelled_at',
    ];

    protected $hidden = ['token_hash', 'otp_hash'];

    protected function casts(): array
    {
        return [
            'token_expires_at'  => 'datetime',
            'otp_expires_at'    => 'datetime',
            'email_verified_at' => 'datetime',
            'signed_at'         => 'datetime',
            'cancelled_at'      => 'datetime',
        ];
    }

    public function contract(): BelongsTo
    {
        return $this->belongsTo(Contract::class);
    }

    public static function hashToken(string $token): string
    {
        return hash('sha256', $token);
    }

    public static function findByToken(string $token): ?self
    {
        return static::where('token_hash', static::hashToken($token))->first();
    }

    public function isSigned(): bool
    {
        return $this->signed_at !== null;
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isExpired(): bool
    {
        return $this->token_expires_at !== null && $this->token_expires_at->isPast();
    }

    /** En attente de signature : ni signée, ni annulée, ni expirée */
    public function isPending(): bool
    {
        return ! $this->isSigned() && ! $this->isCancelled() && ! $this->isExpired();
    }

    /** Données exposées au propriétaire du contrat (jamais d'empreinte de jeton ni de code) */
    public function summary(): array
    {
        return [
            'id'               => $this->id,
            'role'             => $this->role,
            'name'             => $this->name,
            'email'            => $this->email,
            'status'           => $this->isSigned() ? 'signed' : ($this->isCancelled() ? 'cancelled' : ($this->isExpired() ? 'expired' : 'pending')),
            'sent_at'          => $this->role === self::ROLE_CUSTOMER ? $this->created_at : null,
            'token_expires_at' => $this->token_expires_at,
            'signed_at'        => $this->signed_at,
            'signed_name'      => $this->signed_name,
            'ip'               => $this->ip,
            'has_image'        => (bool) $this->signature_image,
        ];
    }
}
