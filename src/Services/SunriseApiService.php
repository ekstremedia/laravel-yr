<?php

namespace Ekstremedia\LaravelYr\Services;

use Ekstremedia\LaravelYr\Support\MetCache;
use Ekstremedia\LaravelYr\Support\UserAgent;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\ResponseInterface;

/**
 * MET's Sunrise 3.0 product, which answers for the sun and for the moon. SunService and
 * MoonService share the request and its caching here, and each formats its own answer.
 */
abstract class SunriseApiService
{
    private const BASE_URL = 'https://api.met.no/weatherapi/sunrise/3.0';

    private ?string $userAgent;

    private int $cacheTtl;

    public function __construct()
    {
        $this->userAgent = config('yr.user_agent');
        $this->cacheTtl = (int) config('yr.cache_ttl', 3600);
    }

    /**
     * Format time to human-readable format
     */
    public function formatTime(?string $time, string $format = 'H:i'): ?string
    {
        if (! $time) {
            return null;
        }

        try {
            return (new \DateTime($time))->format($format);
        } catch (\Exception) {
            return null;
        }
    }

    /**
     * @param  'sun'|'moon'  $body
     * @param  callable(array<string, mixed>): array<string, mixed>  $format
     */
    protected function fetch(string $body, float $latitude, float $longitude, ?string $date, int $offset, callable $format): ?array
    {
        $userAgent = UserAgent::ensure($this->userAgent);

        $query = [
            // MET's terms of service allow at most 4 decimals.
            'lat' => round($latitude, 4),
            'lon' => round($longitude, 4),
            'date' => $date ?: now()->format('Y-m-d'),
        ];

        $cacheKey = "yr_{$body}_{$query['lat']}_{$query['lon']}_{$query['date']}_{$offset}";

        if ($offset !== 0) {
            $query['offset'] = sprintf('%+03d:00', $offset);
        }

        try {
            return MetCache::remember(
                $cacheKey,
                $this->cacheTtl,
                fn (array $headers): ResponseInterface => Http::withHeaders(['User-Agent' => $userAgent] + $headers)
                    ->timeout(10)
                    ->get(self::BASE_URL."/{$body}", $query)
                    ->throw()
                    ->toPsrResponse(),
                $format,
            );
        } catch (\Exception $e) {
            // A request that failed or a body that is not JSON: report it, give the caller null.
            report($e);

            return null;
        }
    }
}
