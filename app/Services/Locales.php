<?php

namespace App\Services;

use App\Models\Language;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Number;

/**
 * Accès au registre des langues (table languages), mis en cache.
 * Si la table est vide ou inaccessible, repli sur config('app.locale').
 */
class Locales
{
    /** Langue des textes source : les clés des traductions sont les textes français. */
    public const SOURCE = 'fr_CA';

    private const CACHE_KEY = 'locales.registry';

    /** @var array<string, array<string, string>> */
    private array $translations = [];

    private ?Collection $languages = null;

    /** @return Collection<int, Language> toutes les langues, triées */
    public function all(): Collection
    {
        if ($this->languages !== null) {
            return $this->languages;
        }

        try {
            $rows = Cache::rememberForever(self::CACHE_KEY, fn () => Language::ordered()->get()->toArray());
            $this->languages = Language::hydrate($rows);
        } catch (\Throwable) {
            $this->languages = collect();
        }

        if ($this->languages->isEmpty()) {
            $this->languages = collect([$this->fallbackLanguage()]);
        }

        return $this->languages;
    }

    /** @return Collection<int, Language> */
    public function active(): Collection
    {
        $active = $this->all()->where('is_active', true)->values();

        return $active->isEmpty() ? collect([$this->default()]) : $active;
    }

    /** @return Collection<int, Language> */
    public function forCommunication(): Collection
    {
        $languages = $this->all()->where('for_communication', true)->values();

        return $languages->isEmpty() ? collect([$this->default()]) : $languages;
    }

    public function default(): Language
    {
        return $this->all()->firstWhere('is_default', true)
            ?? $this->all()->firstWhere('is_active', true)
            ?? $this->all()->first();
    }

    public function defaultCode(): string
    {
        return $this->default()->code;
    }

    /** @return string[] codes des langues actives */
    public function codes(): array
    {
        return $this->active()->pluck('code')->all();
    }

    /** @return string[] */
    public function communicationCodes(): array
    {
        return $this->forCommunication()->pluck('code')->all();
    }

    public function isSupported(?string $code): bool
    {
        return $code !== null && in_array($code, $this->codes(), true);
    }

    public function isMultilingual(): bool
    {
        return $this->active()->count() > 1;
    }

    public function find(?string $code): ?Language
    {
        return $code ? $this->all()->firstWhere('code', $code) : null;
    }

    public function fromUrlPrefix(?string $prefix): ?Language
    {
        return $prefix ? $this->active()->firstWhere('url_prefix', $prefix) : null;
    }

    /**
     * Langue active correspondant à une valeur quelconque (fr_CA, fr-CA, fr, en…),
     * pour l'en-tête Accept-Language ou des données anciennes. Null si aucune.
     */
    public function match(?string $value, bool $communication = false): ?Language
    {
        if (!$value) {
            return null;
        }

        $pool = $communication ? $this->forCommunication() : $this->active();
        $normalized = str_replace('-', '_', $value);

        return $pool->first(fn (Language $l) => strcasecmp($l->code, $normalized) === 0)
            ?? $pool->first(fn (Language $l) => strcasecmp(substr($l->code, 0, 2), substr($normalized, 0, 2)) === 0);
    }

    /** Code de langue de communication valide pour un client (repli : langue par défaut). */
    public function communicationCode(?string $value): string
    {
        return $this->match($value, true)?->code ?? $this->defaultCode();
    }

    /** Montant formaté selon la langue (fr_CA : « 1 234,56 $ », en_CA : « $1,234.56 »). */
    public static function money(float|int|string|null $amount, ?string $locale = null, string $currency = 'CAD'): string
    {
        return Number::currency((float) $amount, in: $currency, locale: $locale ?? app()->getLocale());
    }

    public static function htmlLang(string $code): string
    {
        return str_replace('_', '-', $code);
    }

    /**
     * Taux de couverture des traductions d'interface d'une langue.
     * Référence : les clés de lang/fr_CA.json (langue source, clé = texte français).
     *
     * @return array{exists: bool, total: int, translated: int, percent: int}
     */
    public function coverage(string $code): array
    {
        $reference = $this->readTranslations(self::SOURCE);
        $total = count($reference);
        $path = lang_path("{$code}.json");

        if ($code === self::SOURCE) {
            return ['exists' => File::exists($path), 'total' => $total, 'translated' => $total, 'percent' => 100];
        }

        if (!File::exists($path)) {
            return ['exists' => false, 'total' => $total, 'translated' => 0, 'percent' => 0];
        }

        $translations = $this->readTranslations($code);
        $translated = count(array_filter(array_keys($reference), fn ($key) => filled($translations[$key] ?? null)));

        return [
            'exists'     => true,
            'total'      => $total,
            'translated' => $translated,
            'percent'    => $total ? (int) floor($translated * 100 / $total) : 100,
        ];
    }

    /** @return array<string, string> */
    public function readTranslations(string $code): array
    {
        $path = lang_path("{$code}.json");

        if (!File::exists($path)) {
            return [];
        }

        return json_decode(File::get($path), true) ?: [];
    }

    /**
     * Traductions d'interface à envoyer au front pour une langue.
     * Vide pour la langue source : la clé est déjà le texte à afficher.
     *
     * @return array<string, string>
     */
    public function translationsFor(string $code): array
    {
        if ($code === self::SOURCE) {
            return [];
        }

        $path = lang_path("{$code}.json");
        if (!File::exists($path)) {
            return [];
        }

        return $this->translations[$code] ??= Cache::rememberForever(
            "locales.translations.{$code}.".File::lastModified($path),
            fn () => array_filter($this->readTranslations($code), fn ($value) => is_string($value) && $value !== ''),
        );
    }

    /** @return array<int, array{code: string, native_name: string, url_prefix: string, html_lang: string}> */
    public function activeForFront(): array
    {
        return $this->active()->map(fn (Language $language) => [
            'code'        => $language->code,
            'native_name' => $language->native_name ?: $language->name,
            'url_prefix'  => $language->url_prefix,
            'html_lang'   => $language->htmlLang(),
        ])->values()->all();
    }

    public function flush(): void
    {
        $this->languages = null;
        Cache::forget(self::CACHE_KEY);
    }

    private function fallbackLanguage(): Language
    {
        $code = config('app.locale', 'fr_CA');

        return new Language([
            'code'              => $code,
            'name'              => $code,
            'native_name'       => $code,
            'url_prefix'        => substr($code, 0, 2),
            'is_active'         => true,
            'is_default'        => true,
            'for_communication' => true,
            'order'             => 0,
        ]);
    }
}
