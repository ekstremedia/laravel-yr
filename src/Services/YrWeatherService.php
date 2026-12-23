<?php

namespace Ekstremedia\LaravelYr\Services;

use Ekstremedia\LaravelYr\Exceptions\MissingUserAgentException;
use Ekstremedia\LaravelYr\Support\MetCache;
use Ekstremedia\LaravelYr\Support\UserAgent;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Psr\Http\Message\ResponseInterface;

class YrWeatherService
{
    private ClientInterface $client;

    private ?string $userAgent;

    private int $cacheTtl;

    private int $nowcastCacheTtl;

    private const API_BASE_URL = 'https://api.met.no/weatherapi/locationforecast/2.0/';

    private const NOWCAST_API_URL = 'https://api.met.no/weatherapi/nowcast/2.0/complete';

    /**
     * @param  ClientInterface|null  $client  Inject a client (e.g. Guzzle MockHandler-backed) for
     *                                        testing without hitting the real MET API. Defaults to
     *                                        a real Guzzle client for normal application use.
     * @param  int  $nowcastCacheTtl  Cache TTL in seconds for getNowcast(). MET Nowcast 2.0 updates
     *                                every few minutes, so this is intentionally much shorter than
     *                                the locationforecast $cacheTtl.
     */
    public function __construct(?string $userAgent, int $cacheTtl = 3600, ?ClientInterface $client = null, int $nowcastCacheTtl = 300)
    {
        $this->userAgent = $userAgent;
        $this->cacheTtl = $cacheTtl;
        $this->nowcastCacheTtl = $nowcastCacheTtl;
        $this->client = $client ?? new Client(['base_uri' => self::API_BASE_URL]);
    }

    /**
     * Get weather forecast for given coordinates
     *
     * The answer is cached until the Expires time MET sends with it (or `cache_ttl` when MET
     * sends none), and revalidated with If-Modified-Since once it has expired; see MetCache.
     *
     * @param  int|null  $altitude  Altitude in meters (optional but recommended)
     * @param  bool  $complete  Use complete endpoint with all data (default: false for compact)
     *
     * @throws MissingUserAgentException
     */
    public function getForecast(float $latitude, float $longitude, ?int $altitude = null, bool $complete = false): ?array
    {
        $userAgent = UserAgent::ensure($this->userAgent);

        // Truncate coordinates to max 4 decimals per MET API TOS
        $latitude = round($latitude, 4);
        $longitude = round($longitude, 4);

        $cacheKey = "yr_weather_{$latitude}_{$longitude}_".($altitude ?? 'auto').'_'.($complete ? 'complete' : 'compact');

        $query = [
            'lat' => $latitude,
            'lon' => $longitude,
        ];

        if ($altitude !== null) {
            $query['altitude'] = $altitude;
        }

        try {
            return MetCache::remember(
                $cacheKey,
                $this->cacheTtl,
                fn (array $headers) => $this->request($complete ? 'complete' : 'compact', $query, ['User-Agent' => $userAgent] + $headers),
                fn (array $data): array => $this->formatWeatherData($data),
            );
        } catch (GuzzleException|\JsonException $e) {
            // A request that failed or a body that is not JSON: report it, give the caller null.
            report($e);

            return null;
        }
    }

    /**
     * Get current weather conditions
     */
    public function getCurrentWeather(float $latitude, float $longitude, ?int $altitude = null): ?array
    {
        $forecast = $this->getForecast($latitude, $longitude, $altitude);

        if (! $forecast || empty($forecast['timeseries'])) {
            return null;
        }

        return $forecast['timeseries'][0] ?? null;
    }

    /**
     * Get a MET Nowcast 2.0 short-range precipitation forecast, used for the "next couple of
     * hours" radar-style nowcast box. Coverage is the Nordic countries only (Norway, Sweden,
     * Finland, Denmark); MET responds with a 422 "Outsidegeographicarea" error outside that
     * area. No HTTP or decode failure, and no out-of-coverage response, is thrown: they result in
     * null so that a caller can fall back to the regular forecast without a try/catch.
     * Cached like getForecast(), with `nowcast_cache_ttl` as the fallback when MET sends no
     * Expires.
     *
     * @throws MissingUserAgentException
     */
    public function getNowcast(float $latitude, float $longitude): ?array
    {
        $userAgent = UserAgent::ensure($this->userAgent);

        // Truncate coordinates to max 4 decimals per MET API TOS
        $latitude = round($latitude, 4);
        $longitude = round($longitude, 4);

        try {
            // Absolute URL: overrides the client's locationforecast base_uri while still
            // reusing any test-injected handler/mock.
            return MetCache::remember(
                "yr_nowcast_{$latitude}_{$longitude}",
                $this->nowcastCacheTtl,
                fn (array $headers) => $this->request(self::NOWCAST_API_URL, ['lat' => $latitude, 'lon' => $longitude], ['User-Agent' => $userAgent] + $headers),
                fn (array $data): array => $this->formatNowcastData($data),
            );
        } catch (\Throwable $e) {
            // Includes GuzzleException (e.g. the 422 "Outsidegeographicarea" MET returns
            // for coordinates outside Nordic radar coverage) and JSON decode failures.
            report($e);

            return null;
        }
    }

    /**
     * @param  array<string, mixed>  $query
     * @param  array<string, string>  $headers
     *
     * @throws GuzzleException
     */
    private function request(string $uri, array $query, array $headers): ResponseInterface
    {
        return $this->client->request('GET', $uri, ['query' => $query, 'headers' => $headers]);
    }

    /**
     * Format raw MET Nowcast 2.0 API data into a flat structure
     */
    private function formatNowcastData(array $data): array
    {
        if (! isset($data['properties']['timeseries'])) {
            return ['radar_coverage' => 'unknown', 'updated_at' => null, 'timeseries' => []];
        }

        $meta = $data['properties']['meta'] ?? [];

        $timeseries = [];
        foreach ($data['properties']['timeseries'] as $entry) {
            $instant = $entry['data']['instant']['details'] ?? [];
            $next1h = $entry['data']['next_1_hours'] ?? null;

            $timeseries[] = [
                'time' => $entry['time'],
                'precipitation_rate' => $instant['precipitation_rate'] ?? null,
                'symbol_code' => $next1h['summary']['symbol_code'] ?? null,
            ];
        }

        return [
            'radar_coverage' => $meta['radar_coverage'] ?? 'unknown',
            'updated_at' => $meta['updated_at'] ?? null,
            'timeseries' => $timeseries,
        ];
    }

    /**
     * Format raw API data into a more usable structure
     */
    private function formatWeatherData(array $data): array
    {
        if (! isset($data['properties']['timeseries'])) {
            return [];
        }

        $timeseries = [];
        foreach ($data['properties']['timeseries'] as $entry) {
            $instant = $entry['data']['instant']['details'];
            $next1h = $entry['data']['next_1_hours'] ?? null;
            $next6h = $entry['data']['next_6_hours'] ?? null;
            $next12h = $entry['data']['next_12_hours'] ?? null;

            $timeseries[] = [
                'time' => $entry['time'],

                // Temperature data
                'temperature' => $instant['air_temperature'] ?? null,
                'feels_like' => $this->calculateFeelsLike(
                    $instant['air_temperature'] ?? null,
                    $instant['wind_speed'] ?? null,
                    $instant['relative_humidity'] ?? null
                ),

                // Wind data
                'wind_speed' => $instant['wind_speed'] ?? null,
                'wind_direction' => $instant['wind_from_direction'] ?? null,
                'wind_gust' => $instant['wind_speed_of_gust'] ?? null,

                // Atmospheric conditions
                'humidity' => $instant['relative_humidity'] ?? null,
                'pressure' => $instant['air_pressure_at_sea_level'] ?? null,
                'cloud_coverage' => $instant['cloud_area_fraction'] ?? null,
                'fog' => $instant['fog_area_fraction'] ?? null,
                'dew_point' => $instant['dew_point_temperature'] ?? null,

                // Precipitation
                'precipitation_amount' => $next1h['details']['precipitation_amount'] ?? $next6h['details']['precipitation_amount'] ?? null,
                'precipitation_min' => $next1h['details']['precipitation_amount_min']
                    ?? $next6h['details']['precipitation_amount_min']
                    ?? null,
                'precipitation_max' => $next1h['details']['precipitation_amount_max']
                    ?? $next6h['details']['precipitation_amount_max']
                    ?? null,
                'precipitation_probability' => $next1h['details']['probability_of_precipitation']
                    ?? $next6h['details']['probability_of_precipitation']
                    ?? null,

                // UV index
                'uv_index' => $instant['ultraviolet_index_clear_sky'] ?? null,

                // Symbol/weather condition
                'symbol_code' => $next1h['summary']['symbol_code']
                    ?? $next6h['summary']['symbol_code']
                    ?? $next12h['summary']['symbol_code']
                    ?? null,

                // Span of this step, in hours, so consumers don't need to re-derive it
                // from which next_*_hours block was present.
                'duration_hours' => match (true) {
                    $next1h !== null => 1,
                    $next6h !== null => 6,
                    $next12h !== null => 12,
                    default => null,
                },
            ];
        }

        return [
            'timeseries' => $timeseries,
            'updated_at' => $data['properties']['meta']['updated_at'] ?? null,
            'units' => $data['properties']['meta']['units'] ?? null,
        ];
    }

    /**
     * Calculate feels-like temperature (wind chill or heat index)
     */
    private function calculateFeelsLike(?float $temp, ?float $windSpeed, ?float $humidity): ?float
    {
        if ($temp === null) {
            return null;
        }

        // Wind chill for cold temperatures
        if ($temp <= 10 && $windSpeed !== null && $windSpeed > 1.34) {
            $windKmh = $windSpeed * 3.6;
            $feelsLike = 13.12 + 0.6215 * $temp - 11.37 * pow($windKmh, 0.16) + 0.3965 * $temp * pow($windKmh, 0.16);

            return round($feelsLike, 1);
        }

        // Heat index for warm temperatures
        if ($temp >= 27 && $humidity !== null) {
            $hi = -8.78469475556
                + 1.61139411 * $temp
                + 2.33854883889 * $humidity
                - 0.14611605 * $temp * $humidity
                - 0.012308094 * pow($temp, 2)
                - 0.0164248277778 * pow($humidity, 2)
                + 0.002211732 * pow($temp, 2) * $humidity
                + 0.00072546 * $temp * pow($humidity, 2)
                - 0.000003582 * pow($temp, 2) * pow($humidity, 2);

            return round($hi, 1);
        }

        return $temp;
    }

    /**
     * The icon for a MET symbol code: the published file when there is one (vendor:publish
     * --tag=yr-symbols), else the package's own file inlined as a data URI. Null when there is no
     * icon for the code.
     */
    public function getSymbolUrl(string $symbolCode): ?string
    {
        // The code becomes a file name, so only the shape of MET's codes is accepted.
        if (preg_match('/^[a-z]+(_[a-z]+)?$/', $symbolCode) !== 1) {
            return null;
        }

        $published = "vendor/laravel-yr/symbols/{$symbolCode}.svg";

        if (is_file(public_path($published))) {
            return asset($published);
        }

        $bundled = __DIR__."/../resources/symbols/{$symbolCode}.svg";

        return is_file($bundled) ? 'data:image/svg+xml;base64,'.base64_encode(file_get_contents($bundled)) : null;
    }
}
