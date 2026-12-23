<?php

namespace App\Models;

use App\Services\Locales;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/**
 * Registre des langues de la plateforme (réglage admin).
 * - is_active : proposée pour l'interface et les contenus ;
 * - is_default : langue de repli (une seule, toujours active) ;
 * - for_communication : proposée comme langue de communication des clients.
 */
class Language extends Model
{
    public const CODE_REGEX = '/^[a-z]{2}(_[A-Z]{2})?$/';

    protected $fillable = [
        'code',
        'name',
        'native_name',
        'url_prefix',
        'is_active',
        'is_default',
        'for_communication',
        'order',
    ];

    protected function casts(): array
    {
        return [
            'is_active'         => 'boolean',
            'is_default'        => 'boolean',
            'for_communication' => 'boolean',
            'order'             => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saved(fn () => app(Locales::class)->flush());
        static::deleted(fn () => app(Locales::class)->flush());
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeForCommunication(Builder $query): Builder
    {
        return $query->where('for_communication', true);
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('order')->orderBy('id');
    }

    /** fr_CA → fr-CA (attribut lang HTML, API Intl) */
    public function htmlLang(): string
    {
        return str_replace('_', '-', $this->code);
    }

    public function customersCount(): int
    {
        return Customer::where('communication_language', $this->code)->count();
    }
}
