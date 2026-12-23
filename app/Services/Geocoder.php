<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Géocodage d'une ville / région via Nominatim (OpenStreetMap).
 *
 * Politique d'usage Nominatim : 1 requête/s maximum, User-Agent identifiant l'application, résultats mis en cache.
 * On ne géocode qu'à la demande (bouton « Localiser » ou enregistrement du profil), jamais en masse.
 * Les coordonnées sont arrondies (ROUNDING décimales ≈ 1 km) : position au niveau de la ville, pas de l'adresse.
 */
class Geocoder
{
    public const ROUNDING = 2;

    /**
     * @return array{latitude: float, longitude: float, label: string}|null
     */
    public function locate(string $query): ?array
    {
        $query = trim(preg_replace('/\s+/', ' ', $query));
        if ($query === '') {
            return null;
        }

        $key = 'geocode:'.md5(mb_strtolower($query));

        if (Cache::has($key)) {
            return Cache::get($key) ?: null;
        }

        try {
            // Verrou : au plus une requête Nominatim à la fois (politique 1 req/s)
            $result = Cache::lock('geocode:nominatim', 5)->block(5, function () use ($query) {
                $elapsed = microtime(true) - (float) Cache::get('geocode:last', 0);
                if ($elapsed < 1) {
                    usleep((int) ((1 - $elapsed) * 1_000_000));
                }

                $response = Http::withHeaders([
                    'User-Agent'      => config('services.nominatim.user_agent'),
                    'Accept-Language' => str_replace('_', '-', app()->getLocale()),
                ])
                    ->timeout(5)
                    ->get(rtrim(config('services.nominatim.url'), '/').'/search', [
                        'q'      => $query,
                        'format' => 'jsonv2',
                        'limit'  => 1,
                    ]);

                Cache::put('geocode:last', microtime(true), 10);

                return $response->successful() ? ($response->json()[0] ?? null) : false;
            });
        } catch (Throwable $e) {
            Log::warning('Géocodage impossible', ['query' => $query, 'error' => $e->getMessage()]);

            return null;
        }

        if ($result === false) {
            return null; // erreur du service : pas de mise en cache, on pourra réessayer
        }

        $location = $result ? [
            'latitude'  => self::round((float) $result['lat']),
            'longitude' => self::round((float) $result['lon']),
            'label'     => (string) ($result['display_name'] ?? $query),
        ] : null;

        // Lieu introuvable : mis en cache aussi (moins longtemps) pour ne pas réinterroger le service
        Cache::put($key, $location ?? [], $location ? now()->addDays(30) : now()->addDay());

        return $location;
    }

    public static function round(float $value): float
    {
        return round($value, self::ROUNDING);
    }
}
