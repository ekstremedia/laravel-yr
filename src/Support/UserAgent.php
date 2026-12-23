<?php

namespace Ekstremedia\LaravelYr\Support;

use Ekstremedia\LaravelYr\Exceptions\MissingUserAgentException;
use Illuminate\Support\Str;

/**
 * The identification sent to MET Norway and to OpenStreetMap's Nominatim. Both require one that
 * names the application, and MET bans made-up ones, so there is no default to fall back on.
 */
final class UserAgent
{
    /**
     * Addresses this package shipped as a default or an example. A published config file or a
     * copied .env line can still carry one.
     */
    private const PLACEHOLDERS = ['contact@example.com', 'your.email@example.com'];

    /**
     * The value to send.
     *
     * @throws MissingUserAgentException when it is unset, blank or holds a placeholder
     */
    public static function ensure(?string $userAgent): string
    {
        $userAgent = trim((string) $userAgent);

        if ($userAgent === '' || Str::contains($userAgent, self::PLACEHOLDERS, true)) {
            throw new MissingUserAgentException;
        }

        return $userAgent;
    }
}
