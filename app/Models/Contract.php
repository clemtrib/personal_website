<?php

namespace App\Models;

use App\Services\Locales;
use App\Support\AmendmentClauses;
use App\Support\ContractClauses;
use App\Support\DemandLetterClauses;
use App\Support\NdaClauses;
use App\Support\QuoteClauses;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Document juridique : contrat de service, lettre de mise en demeure, entente de confidentialité (NDA) ou avenant à un contrat.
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
    public const TYPE_NDA = 'nda';
    public const TYPE_AMENDMENT = 'amendment';
    public const TYPE_QUOTE = 'quote';

    /**
     * prefix : référence (CT-0001) · library : clauses génériques · route : préfixe des noms de route
     * signable : signature électronique possible · file : préfixe du nom de fichier PDF
     */
    public const TYPES = [
        self::TYPE_CONTRACT      => ['prefix' => 'CT', 'library' => ContractClauses::class, 'route' => 'contracts', 'signable' => true, 'file' => 'contrat'],
        self::TYPE_DEMAND_LETTER => ['prefix' => 'MD', 'library' => DemandLetterClauses::class, 'route' => 'demand-letters', 'signable' => false, 'file' => 'mise-en-demeure'],
        self::TYPE_NDA           => ['prefix' => 'NDA', 'library' => NdaClauses::class, 'route' => 'ndas', 'signable' => true, 'file' => 'entente-confidentialite'],
        self::TYPE_AMENDMENT     => ['prefix' => 'AV', 'library' => AmendmentClauses::class, 'route' => 'amendments', 'signable' => true, 'file' => 'avenant'],
        self::TYPE_QUOTE         => ['prefix' => 'SO', 'library' => QuoteClauses::class, 'route' => 'quotes', 'signable' => true, 'file' => 'soumission'],
    ];

    /** Soumission : réglages par défaut (lignes chiffrées, validité) */
    public const QUOTE_META = ['lines' => [], 'valid_days' => 30];

    public const STATUS_DRAFT = 'draft';
    public const STATUS_FINALIZED = 'finalized';
    /** Contrat signé électroniquement par les deux parties */
    public const STATUS_SIGNED = 'signed';

    /** Réglages par défaut d'une mise en demeure */
    public const DEMAND_LETTER_META = [
        'delay_days' => 10,
        'delivery'   => 'Par courrier recommandé et par courriel',
        'reserves'   => true,
        'place'      => null,
        'salutation' => 'Madame, Monsieur,',
    ];

    protected $fillable = ['user_id', 'type', 'customer_id', 'related_contract_id', 'number', 'title', 'status', 'effective_date', 'provider', 'customer', 'clauses', 'bills', 'meta', 'finalized_at',
        'original_pdf_path', 'document_sha256', 'signed_pdf_path', 'signed_pdf_sha256', 'signed_at'];

    protected $hidden = ['original_pdf_path', 'signed_pdf_path'];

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
            'signed_at'      => 'datetime',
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

    /** Factures rattachées à ce contrat */
    public function linkedBills(): BelongsToMany
    {
        return $this->belongsToMany(Bill::class, 'contract_bill')->withTimestamps();
    }

    /** Mise en demeure : contrat cité dans la lettre ; avenant : contrat modifié */
    public function relatedContract(): BelongsTo
    {
        return $this->belongsTo(self::class, 'related_contract_id');
    }

    /** Date qui fait foi : signature électronique, sinon entrée en vigueur */
    public function agreementDate(): ?Carbon
    {
        return $this->signed_at ?? $this->effective_date;
    }

    /**
     * Contrats finalisés ou signés d'un client, citables dans une mise en demeure (plus récents d'abord).
     *
     * @return Collection<int, array{id: int, reference: string, title: string, date: ?string, signed: bool, bill_ids: list<int>}>
     */
    public static function citableContractsFor(int $userId, int $customerId): Collection
    {
        return static::where('user_id', $userId)->ofType(self::TYPE_CONTRACT)->where('customer_id', $customerId)
            ->whereIn('status', [self::STATUS_FINALIZED, self::STATUS_SIGNED])
            ->with('linkedBills:id')
            ->orderByDesc('signed_at')->orderByDesc('effective_date')->orderByDesc('id')
            ->get()
            ->map(fn (self $c) => [
                'id'        => $c->id,
                'reference' => $c->reference,
                'title'     => $c->title,
                'date'      => $c->agreementDate()?->toDateString(),
                'signed'    => $c->isSigned(),
                'bill_ids'  => $c->linkedBills->pluck('id')->all(),
            ]);
    }

    /** Contrat à citer par défaut : celui rattaché aux factures visées, sinon le plus récent signé */
    public static function defaultRelatedContract(int $userId, int $customerId, array $billIds): ?int
    {
        $contracts = static::citableContractsFor($userId, $customerId);

        return ($contracts->first(fn ($c) => array_intersect($c['bill_ids'], $billIds))
            ?? $contracts->firstWhere('signed', true))['id'] ?? null;
    }

    public function signatures(): HasMany
    {
        return $this->hasMany(ContractSignature::class)->orderBy('id');
    }

    public function sends(): HasMany
    {
        return $this->hasMany(DocumentSend::class)->latest('id');
    }

    /** Dernière demande de signature non annulée pour un rôle (prestataire ou client) */
    public function signatureFor(string $role): ?ContractSignature
    {
        return $this->signatures()->where('role', $role)->whereNull('cancelled_at')->latest('id')->first();
    }

    public function scopeOfType(Builder $query, string $type): Builder
    {
        return $query->where('type', $type);
    }

    /** Finalisé ou signé : le contenu n'est plus modifiable */
    public function isFinalized(): bool
    {
        return in_array($this->status, [self::STATUS_FINALIZED, self::STATUS_SIGNED], true);
    }

    public function isSigned(): bool
    {
        return $this->status === self::STATUS_SIGNED;
    }

    public function isDemandLetter(): bool
    {
        return $this->type === self::TYPE_DEMAND_LETTER;
    }

    /** Contrat, entente de confidentialité ou avenant : signature électronique possible */
    public function isSignable(): bool
    {
        return self::TYPES[$this->type]['signable'] ?? false;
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
     * Factures impayées d'un client : envoyées, non annulées, pas entièrement payées, avec un solde positif
     * (notes de crédit et paiements partiels déduits).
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
            ->withSum('creditNotes', 'total')
            ->orderBy('created_at')
            ->get()
            ->map(fn (Bill $bill) => [
                'id'      => $bill->id,
                'number'  => '#'.$bill->displayNumber(),
                'date'    => $bill->created_at->toDateString(),
                'sent_at' => $bill->sent_at?->toDateString(),
                // Total net des notes de crédit : la mise en demeure ne réclame que ce qui est réellement dû
                'total'   => round((float) $bill->total - (float) $bill->credit_notes_sum_total, 2),
                'paid'    => round((float) $bill->payments_sum_amount, 2),
                'balance' => round((float) $bill->total - (float) $bill->credit_notes_sum_total - (float) $bill->payments_sum_amount, 2),
            ])
            ->filter(fn ($b) => $b['balance'] > 0.004)
            ->values();
    }

    public function isQuote(): bool
    {
        return $this->type === self::TYPE_QUOTE;
    }

    /**
     * Soumission : sous-total, taxes (mêmes règles que les factures : TPS 5 % et TVQ 9,975 % si le prestataire
     * a ses deux numéros) et total.
     *
     * @return array{subtotal: float, tps: ?float, tvq: ?float, total: float}
     */
    public function quoteTotals(): array
    {
        $subtotal = round(collect(($this->meta ?? [])['lines'] ?? [])->sum(fn ($l) => (float) ($l['quantity'] ?? 0) * (float) ($l['rate'] ?? 0)), 2);
        $taxed = ! empty($this->provider['tps']) && ! empty($this->provider['tvq']);
        $tps = $taxed ? round($subtotal * 0.05, 2) : null;
        $tvq = $taxed ? round($subtotal * 0.09975, 2) : null;

        return ['subtotal' => $subtotal, 'tps' => $tps, 'tvq' => $tvq, 'total' => round($subtotal + ($tps ?? 0) + ($tvq ?? 0), 2)];
    }

    public function quoteValidUntil(): ?Carbon
    {
        return $this->effective_date?->copy()->addDays((int) (($this->meta ?? [])['valid_days'] ?? self::QUOTE_META['valid_days']));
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

    /** Valeurs des variables {{…}} : contrat cité (mise en demeure, avenant) et montants (mise en demeure) */
    public function variables(): array
    {
        $vars = [];
        if (in_array($this->type, [self::TYPE_DEMAND_LETTER, self::TYPE_AMENDMENT], true)) {
            $vars['contrat'] = $this->relatedContract ? "{$this->relatedContract->reference} « {$this->relatedContract->title} »" : '[contrat]';
            $vars['date_contrat'] = $this->relatedContract?->agreementDate()?->translatedFormat('j F Y') ?? '[date du contrat]';
        }
        if ($this->isQuote()) {
            $vars['total'] = Locales::money($this->quoteTotals()['total']);
            $vars['date_validite'] = $this->quoteValidUntil()?->translatedFormat('j F Y') ?? '[date de validité]';
        }
        if ($this->isDemandLetter()) {
            $vars += [
                'montant_du'      => Locales::money($this->amountDue()),
                'nombre_factures' => (string) count($this->bills ?? []),
                'delai'           => (string) (int) $this->meta('delay_days'),
                'date_limite'     => $this->deadline()?->translatedFormat('j F Y') ?? '[date limite]',
            ];
        }

        return $vars;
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
