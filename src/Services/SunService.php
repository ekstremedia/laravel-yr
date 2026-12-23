<?php

namespace Ekstremedia\LaravelYr\Services;

/** Sunrise and sunset, from MET's Sunrise 3.0. */
class SunService extends SunriseApiService
{
    /**
     * Get sunrise/sunset data for given coordinates and date
     *
     * @param  float  $latitude  Latitude (-90 to 90)
     * @param  float  $longitude  Longitude (-180 to 180)
     * @param  string|null  $date  Date in Y-m-d format (default: today)
     * @param  int  $offset  Timezone offset in hours (default: 0 for UTC)
     */
    public function getSunData(float $latitude, float $longitude, ?string $date = null, int $offset = 0): ?array
    {
        return $this->fetch('sun', $latitude, $longitude, $date, $offset, fn (array $data): array => $this->formatSunData($data));
    }

    /**
     * Format sun data to a more usable structure
     */
    private function formatSunData(array $data): array
    {
        $properties = $data['properties'] ?? [];

        return [
            'sunrise' => [
                'time' => $properties['sunrise']['time'] ?? null,
                'azimuth' => $properties['sunrise']['azimuth'] ?? null,
            ],
            'sunset' => [
                'time' => $properties['sunset']['time'] ?? null,
                'azimuth' => $properties['sunset']['azimuth'] ?? null,
            ],
            'solar_noon' => [
                'time' => $properties['solarnoon']['time'] ?? null,
                'elevation' => $properties['solarnoon']['disc_centre_elevation'] ?? null,
                'visible' => $properties['solarnoon']['visible'] ?? false,
            ],
            'solar_midnight' => [
                'time' => $properties['solarmidnight']['time'] ?? null,
                'elevation' => $properties['solarmidnight']['disc_centre_elevation'] ?? null,
                'visible' => $properties['solarmidnight']['visible'] ?? false,
            ],
            'daylight_duration' => $this->calculateDaylightDuration(
                $properties['sunrise']['time'] ?? null,
                $properties['sunset']['time'] ?? null
            ),
            'coordinates' => $data['geometry']['coordinates'] ?? [$properties['longitude'] ?? null, $properties['latitude'] ?? null],
            'interval' => $data['when']['interval'] ?? null,
        ];
    }

    /**
     * Calculate daylight duration in hours and minutes
     */
    private function calculateDaylightDuration(?string $sunrise, ?string $sunset): ?array
    {
        if (! $sunrise || ! $sunset) {
            return null;
        }

        try {
            $sunriseTime = new \DateTime($sunrise);
            $sunsetTime = new \DateTime($sunset);
            $diff = $sunriseTime->diff($sunsetTime);

            return [
                'hours' => $diff->h,
                'minutes' => $diff->i,
                'total_minutes' => ($diff->h * 60) + $diff->i,
            ];
        } catch (\Exception $e) {
            return null;
        }
    }
}
