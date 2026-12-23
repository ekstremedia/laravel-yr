<?php

namespace Ekstremedia\LaravelYr\Services;

use Ekstremedia\LaravelYr\Support\UserAgent;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Illuminate\Support\Facades\Cache;

class GeocodingService
{
    private ClientInterface $client;

    private const NOMINATIM_URL = 'https://nominatim.openstreetmap.org';

    /**
     * @param  ClientInterface|null  $client  Inject a client to test without hitting Nominatim.
     */
    public function __construct(private ?string $userAgent, ?ClientInterface $client = null)
    {
        $this->client = $client ?? new Client(['base_uri' => self::NOMINATIM_URL]);
    }

    /**
     * Geocode an address to coordinates
     *
     * @return array|null Returns ['latitude' => float, 'longitude' => float, 'display_name' => string] or null
     */
    public function geocode(string $address): ?array
    {
        $userAgent = UserAgent::ensure($this->userAgent);

        return Cache::remember('geocode_'.md5($address), 86400 * 7, function () use ($address, $userAgent) {
            $result = $this->lookUp('/search', ['q' => $address, 'limit' => 1], $userAgent)[0] ?? null;

            if ($result === null) {
                return null;
            }

            // Truncate to max 4 decimals per MET API TOS
            return [
                'latitude' => round((float) $result['lat'], 4),
                'longitude' => round((float) $result['lon'], 4),
                'display_name' => $result['display_name'],
                'address' => $result['address'] ?? [],
            ];
        });
    }

    /**
     * Reverse geocode coordinates to an address
     */
    public function reverseGeocode(float $latitude, float $longitude): ?array
    {
        $userAgent = UserAgent::ensure($this->userAgent);

        return Cache::remember("reverse_geocode_{$latitude}_{$longitude}", 86400 * 7, function () use ($latitude, $longitude, $userAgent) {
            $data = $this->lookUp('/reverse', ['lat' => $latitude, 'lon' => $longitude], $userAgent);

            if (! isset($data['display_name'])) {
                return null;
            }

            return [
                'display_name' => $data['display_name'],
                'address' => $data['address'] ?? [],
            ];
        });
    }

    /**
     * What Nominatim answers, or null when it cannot be reached.
     *
     * @param  array<string, mixed>  $query
     */
    private function lookUp(string $path, array $query, string $userAgent): ?array
    {
        try {
            $response = $this->client->request('GET', $path, [
                'query' => $query + ['format' => 'json', 'addressdetails' => 1],
                'headers' => ['User-Agent' => $userAgent],
            ]);

            $data = json_decode((string) $response->getBody(), true);

            return is_array($data) ? $data : null;
        } catch (GuzzleException $e) {
            report($e);

            return null;
        }
    }
}
