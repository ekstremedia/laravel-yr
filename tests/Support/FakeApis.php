<?php

namespace Ekstremedia\LaravelYr\Tests\Support;

use GuzzleHttp\Client;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Http;
use Psr\Http\Message\RequestInterface;

/**
 * Answers in MET's and Nominatim's place, so that no test reaches the network. MET's terms of
 * service are about real applications; a test run has no business asking it anything.
 */
final class FakeApis
{
    /** @var list<RequestInterface> every request the fake clients were given; cleared for each test */
    public static array $requests = [];

    /** A Guzzle client that answers forecast, nowcast and geocoding requests. */
    public static function client(): Client
    {
        return new Client(['handler' => HandlerStack::create(function (RequestInterface $request) {
            self::$requests[] = $request;

            return Create::promiseFor(self::answer($request->getUri()->getPath()));
        })]);
    }

    /** Fakes MET's sunrise product, which answers for the sun and for the moon (Laravel's HTTP client). */
    public static function sunrise(): void
    {
        Http::fake([
            '*/weatherapi/sunrise/3.0/sun*' => Http::response(['properties' => [
                'sunrise' => ['time' => '2026-12-23T08:56+00:00', 'azimuth' => 140.2],
                'sunset' => ['time' => '2026-12-23T13:41+00:00', 'azimuth' => 219.7],
                'solarnoon' => ['time' => '2026-12-23T11:18+00:00', 'disc_centre_elevation' => 6.9, 'visible' => true],
                'solarmidnight' => ['time' => '2026-12-23T23:18+00:00', 'disc_centre_elevation' => -44.7, 'visible' => false],
            ]]),
            '*/weatherapi/sunrise/3.0/moon*' => Http::response(['properties' => [
                'moonrise' => ['time' => '2026-12-23T12:10+00:00', 'azimuth' => 45.1],
                'moonset' => ['time' => '2026-12-23T08:30+00:00', 'azimuth' => 310.4],
                'high_moon' => ['time' => '2026-12-23T23:05+00:00', 'disc_centre_elevation' => 48.3, 'visible' => true],
                'low_moon' => ['time' => '2026-12-23T11:05+00:00', 'disc_centre_elevation' => -3.2, 'visible' => false],
                'moonphase' => 172.4,
            ]]),
        ]);
    }

    /**
     * A Locationforecast body.
     *
     * @param  array<string, float>  $steps  temperature by time (ISO 8601)
     * @return array<string, mixed>
     */
    public static function forecast(array $steps = ['2026-12-23T09:00:00Z' => 5.0], string $symbol = 'clearsky_day'): array
    {
        $timeseries = [];
        foreach ($steps as $time => $temperature) {
            $timeseries[] = [
                'time' => $time,
                'data' => [
                    'instant' => ['details' => ['air_temperature' => $temperature, 'wind_speed' => 2.0, 'relative_humidity' => 80.0]],
                    'next_1_hours' => ['summary' => ['symbol_code' => $symbol], 'details' => ['precipitation_amount' => 0.0]],
                ],
            ];
        }

        return ['properties' => ['meta' => ['updated_at' => '2026-12-23T07:00:00Z', 'units' => []], 'timeseries' => $timeseries]];
    }

    private static function answer(string $path): Response
    {
        $body = match (true) {
            str_ends_with($path, '/search') => [[
                'lat' => '59.913868217', 'lon' => '10.752245396', 'display_name' => 'Oslo, Norway',
            ]],
            str_ends_with($path, '/reverse') => ['display_name' => 'Oslo, Norway'],
            str_contains($path, 'nowcast') => ['properties' => [
                'meta' => ['radar_coverage' => 'ok'],
                'timeseries' => [['time' => '2026-12-23T09:05:00Z', 'data' => ['instant' => ['details' => ['precipitation_rate' => 0.0]]]]],
            ]],
            str_ends_with($path, 'compact'), str_ends_with($path, 'complete') => self::forecast(),
            default => null,
        };

        return $body === null ? new Response(404) : new Response(200, [], json_encode($body));
    }
}
