<?php

namespace Ekstremedia\LaravelYr\Services;

/** Moon phase, moonrise and moonset, from MET's Sunrise 3.0. */
class MoonService extends SunriseApiService
{
    /**
     * Get moon phase and rise/set data for given coordinates and date
     *
     * @param  float  $latitude  Latitude (-90 to 90)
     * @param  float  $longitude  Longitude (-180 to 180)
     * @param  string|null  $date  Date in Y-m-d format (default: today)
     * @param  int  $offset  Timezone offset in hours (default: 0 for UTC)
     */
    public function getMoonData(float $latitude, float $longitude, ?string $date = null, int $offset = 0): ?array
    {
        return $this->fetch('moon', $latitude, $longitude, $date, $offset, fn (array $data): array => $this->formatMoonData($data));
    }

    /**
     * Format moon data to a more usable structure
     */
    private function formatMoonData(array $data): array
    {
        $properties = $data['properties'] ?? [];

        return [
            'moonrise' => [
                'time' => $properties['moonrise']['time'] ?? null,
                'azimuth' => $properties['moonrise']['azimuth'] ?? null,
            ],
            'moonset' => [
                'time' => $properties['moonset']['time'] ?? null,
                'azimuth' => $properties['moonset']['azimuth'] ?? null,
            ],
            'high_moon' => [
                'time' => $properties['high_moon']['time'] ?? null,
                'elevation' => $properties['high_moon']['disc_centre_elevation'] ?? null,
                'visible' => $properties['high_moon']['visible'] ?? false,
            ],
            'low_moon' => [
                'time' => $properties['low_moon']['time'] ?? null,
                'elevation' => $properties['low_moon']['disc_centre_elevation'] ?? null,
                'visible' => $properties['low_moon']['visible'] ?? false,
            ],
            'moon_phase' => $properties['moonphase'] ?? null,
            'phase_name' => $this->getMoonPhaseName($properties['moonphase'] ?? null),
            'phase_emoji' => $this->getMoonPhaseEmoji($properties['moonphase'] ?? null),
            'coordinates' => $data['geometry']['coordinates'] ?? [$properties['longitude'] ?? null, $properties['latitude'] ?? null],
            'interval' => $data['when']['interval'] ?? null,
        ];
    }

    /**
     * Get moon phase name from degree value
     */
    public function getMoonPhaseName(?float $phase): string
    {
        if ($phase === null) {
            return 'Unknown';
        }

        // Normalize to 0-360
        $phase = fmod($phase, 360);
        if ($phase < 0) {
            $phase += 360;
        }

        if ($phase < 22.5 || $phase >= 337.5) {
            return 'New Moon';
        } elseif ($phase < 67.5) {
            return 'Waxing Crescent';
        } elseif ($phase < 112.5) {
            return 'First Quarter';
        } elseif ($phase < 157.5) {
            return 'Waxing Gibbous';
        } elseif ($phase < 202.5) {
            return 'Full Moon';
        } elseif ($phase < 247.5) {
            return 'Waning Gibbous';
        } elseif ($phase < 292.5) {
            return 'Last Quarter';
        } else {
            return 'Waning Crescent';
        }
    }

    /**
     * Get moon phase emoji
     */
    public function getMoonPhaseEmoji(?float $phase): string
    {
        if ($phase === null) {
            return '🌑';
        }

        // Normalize to 0-360
        $phase = fmod($phase, 360);
        if ($phase < 0) {
            $phase += 360;
        }

        if ($phase < 22.5 || $phase >= 337.5) {
            return '🌑'; // New Moon
        } elseif ($phase < 67.5) {
            return '🌒'; // Waxing Crescent
        } elseif ($phase < 112.5) {
            return '🌓'; // First Quarter
        } elseif ($phase < 157.5) {
            return '🌔'; // Waxing Gibbous
        } elseif ($phase < 202.5) {
            return '🌕'; // Full Moon
        } elseif ($phase < 247.5) {
            return '🌖'; // Waning Gibbous
        } elseif ($phase < 292.5) {
            return '🌗'; // Last Quarter
        } else {
            return '🌘'; // Waning Crescent
        }
    }
}
