<?php

namespace Ekstremedia\LaravelYr\Support;

use Illuminate\Support\Facades\Cache;
use Psr\Http\Message\ResponseInterface;

/**
 * Keeps an answer from MET the way its terms of service ask: served from the cache until its
 * Expires time, then revalidated with If-Modified-Since, so that a 304 Not Modified reuses the
 * last body.
 *
 * Two entries per request. The fresh one holds the formatted answer until Expires (or the fallback
 * TTL when MET sends none); while it exists MET is not asked at all. The stale one holds the same
 * answer and its Last-Modified for a day, outliving the fresh one, so that an expired answer can
 * be revalidated. A failed request is never cached, so the next call tries again.
 */
final class MetCache
{
    /**
     * How long the last good answer is kept for revalidation after it has expired: long enough to
     * cover any sensible polling interval, short enough that an abandoned location does not stay
     * in the cache for good.
     */
    private const STALE_TTL = 86400;

    /**
     * @param  callable(array<string, string>): ResponseInterface  $request  sends the request with
     *                                                                       these extra headers,
     *                                                                       and throws on an
     *                                                                       error status
     * @param  callable(array<string, mixed>): array<string, mixed>  $format
     *
     * @throws \JsonException when the body is not JSON, and whatever $request throws
     */
    public static function remember(string $key, int $fallbackTtl, callable $request, callable $format): ?array
    {
        $fresh = Cache::get($key);

        if (is_array($fresh)) {
            return $fresh;
        }

        $staleKey = "{$key}_stale";
        $stale = Cache::get($staleKey);
        $stale = is_array($stale) && array_key_exists('data', $stale) ? $stale : null;

        $since = $stale['last_modified'] ?? null;
        $response = $request($since ? ['If-Modified-Since' => $since] : []);

        if ($response->getStatusCode() === 304) {
            if ($stale === null) {
                // MET only answers 304 to a conditional request, which needs a stale copy.
                return null;
            }

            $data = $stale['data'];
        } else {
            $data = $format(json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR));
            $since = null;
        }

        Cache::put($key, $data, self::ttl($response->getHeaderLine('Expires'), $fallbackTtl));
        Cache::put($staleKey, ['data' => $data, 'last_modified' => $response->getHeaderLine('Last-Modified') ?: $since], self::STALE_TTL);

        return $data;
    }

    /**
     * Seconds until MET's Expires time, at least 60 so that a past or clock-skewed Expires does
     * not send a request on every call; the fallback when the header is missing or unreadable.
     */
    private static function ttl(string $expires, int $fallbackTtl): int
    {
        $expiresAt = $expires === '' ? false : strtotime($expires);

        return $expiresAt === false ? $fallbackTtl : max(60, $expiresAt - now()->getTimestamp());
    }
}
