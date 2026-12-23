<?php

namespace App\Models;

use App\Services\Locales;
use App\Support\ContractClauses;
use App\Support\DemandLetterClauses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Document juridique : contrat de service (type contract) ou lettre de mise en demeure (type demand_letter).
 *
 * - Coordonnées des parties figées à la création (modifiables tant que le document est un brouillon).
 * - Clauses / paragraphes copiés dans le document : modifier la bibliothèque ne change pas les documents existants.
 * - Mise en demeure : copie des factures impayées visées (`bills`), réglages dans `meta`.
 * - Un document finalisé n'est plus modifiable (on le duplique pour repartir de son contenu).
 */
class Contract extends Model
{
    public const TYPE_CONTRACT = 'contract';
    public const TYPE_DEMAND_LETTER = 'demand_letter';

    public const TYPES = [
        self::TYPE_CONTRACT      => ['prefix' => 'CT', 'library' => ContractClauses::class, 'route' => 'contracts'],
        self::TYPE_DEMAND_LETTER => ['prefix' => 'MD', 'library' => DemandLetterClauses::class, 'route' => 'demand-letters'],
    ];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_FINALIZED = 'finalized';

    /** Réglages par défaut d'une mise en demeure */
    public const DEMAND_LETTER_META = [
        'delay_days' => 10,
        'delivery'   => 'Par courrier recommandé et par courriel',
        'reserves'   => true,
        'place'      => null,
        'salutation' => 'Madame, Monsieur,',
    ];

    protected $fillable = ['user_id', 'type', 'customer_id', 'number', 'title', 'status', 'effective_date', 'provider', 'customer', 'clauses', 'bills', 'meta', 'finalized_at'];

    protected $appends = ['reference'];

    protected $attributes = ['type' => self::TYPE_CONTRACT];

    protected function casts(): array
    {
        return [
            'provider'       => 'array',
            'customer'       => 'array',
            'clauses'        => 'array',
            'bills'          => 'array',
            'meta'           => 'array',
            'effective_date' => 'date:Y-m-d',
            'finalized_at'   => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function customerRecord(): BelongsTo
    {
        return $this->belongsTo(Customer::class, 'customer_id');
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    public function isFinalized(): bool
    {
        return $this->status === self::STATUS_FINALIZED;
    }

    public function isDemandLetter(): bool
    {
        return $this->type === self::TYPE_DEMAND_LETTER;
    }

    /** @return class-string<ContractClauses|DemandLetterClauses> */
    public static function libraryFor(string $type): string
    {
        return self::TYPES[$type]['library'];
    }

    /** Référence affichée : CT-0001, MD-0001 (séquence propre à l'utilisateur et au type) */
    public function getReferenceAttribute(): string
    {
        return sprintf('%s-%04d', self::TYPES[$this->type ?? self::TYPE_CONTRACT]['prefix'], $this->number);
    }

    /** Prochain numéro de l'utilisateur pour ce type, à appeler dans une transaction */
    public static function nextNumberFor(int $userId, string $type = self::TYPE_CONTRACT): int
    {
        return (int) static::where('user_id', $userId)->where('type', $type)->lockForUpdate()->max('number') + 1;
    }

    /** Coordonnées du prestataire, depuis Paramètres › Facturation */
    public static function providerSnapshot(User $user): array
    {
        return [
            'person_name'    => $user->billing_person_name ?: $user->name,
            'company'        => $user->billing_name,
            'neq'            => $user->neq,
            'address_line_1' => $user->billing_address_line_1,
            'address_line_2' => $user->billing_address_line_2,
            'city'           => $user->billing_city,
            'province'       => $user->billing_province,
            'zip_code'       => $user->billing_zip_code,
            'email'          => $user->email,
            'phone'          => $user->billing_phone,
            'tps'            => $user->no_tps,
            'tvq'            => $user->no_tvq,
        ];
    }

    /** Coordonnées du client, depuis sa fiche */
    public static function customerSnapshot(?Customer $customer): array
    {
        return [
            'person_name'    => $customer?->name,
            'company'        => $customer?->company,
            'neq'            => $customer?->neq,
            'address_line_1' => $customer?->address_line_1,
            'address_line_2' => $customer?->address_line_2,
            'city'           => $customer?->city,
            'province'       => $customer?->province,
            'zip_code'       => $customer?->zip_code,
            'email'          => $customer?->email,
        ];
    }

    /**
     * Factures impayées d'un client : envoyées, non annulées, pas entièrement payées, avec un solde positif.
     *
     * @return Collection<int, array{id: int, number: string, date: string, sent_at: ?string, total: float, paid: float, balance: float}>
     */
    public static function unpaidBillsFor(int $userId, int $customerId, ?array $onlyIds = null): Collection
    {
        return Bill::query()
            ->where('user_id', $userId)
            ->where('customer_id', $customerId)
            ->where('is_send', true)
            ->where('is_cancelled', false)
            ->where('is_paid', false)
            ->when($onlyIds !== null, fn ($q) => $q->whereIn('id', $onlyIds))
            ->withSum('payments', 'amount')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Bill $bill) => [
                'id'      => $bill->id,
                'number'  => '#'.$bill->id,
                'date'    => $bill->created_at->toDateString(),
                'sent_at' => $bill->sent_at?->toDateString(),
                'total'   => round((float) $bill->total, 2),
                'paid'    => round((float) $bill->payments_sum_amount, 2),
                'balance' => round((float) $bill->total - (float) $bill->payments_sum_amount, 2),
            ])
            ->filter(fn ($b) => $b['balance'] > 0.004)
            ->values();
    }

    public function meta(string $key): mixed
    {
        return ($this->meta ?? [])[$key] ?? self::DEMAND_LETTER_META[$key] ?? null;
    }

    public function amountDue(): float
    {
        return round(collect($this->bills ?? [])->sum('balance'), 2);
    }

    public function deadline(): ?Carbon
    {
        return $this->effective_date?->copy()->addDays((int) $this->meta('delay_days'));
    }

    /** Valeurs des variables {{…}} (mises en demeure) */
    public function variables(): array
    {
        if (! $this->isDemandLetter()) {
            return [];
        }

        return [
            'montant_du'      => Locales::money($this->amountDue()),
            'nombre_factures' => (string) count($this->bills ?? []),
            'delai'           => (string) (int) $this->meta('delay_days'),
            'date_limite'     => $this->deadline()?->translatedFormat('j F Y') ?? '[date limite]',
        ];
    }

    /** Corps d'une clause avec les variables remplacées (PDF) */
    public function renderBody(string $body): string
    {
        $vars = $this->variables();

        return preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', fn ($m) => array_key_exists($m[1], $vars) ? e($vars[$m[1]]) : $m[0], $body);
    }

    /** Champs [à compléter] restant dans les clauses */
    public function blanksCount(): int
    {
        return collect($this->clauses ?? [])->sum(fn ($c) => preg_match_all('/\[[^\[\]<>]{1,80}\]/u', strip_tags((string) ($c['body'] ?? ''))));
    }

    public static function createFor(User $user, array $attributes): self
    {
        $type = $attributes['type'] ?? self::TYPE_CONTRACT;

        return DB::transaction(fn () => static::create(array_merge([
            'user_id' => $user->id,
            'type'    => $type,
            'number'  => static::nextNumberFor($user->id, $type),
            'status'  => self::STATUS_DRAFT,
            'clauses' => [],
        ], $attributes)));
    }
}
