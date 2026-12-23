<?php

use Ekstremedia\LaravelYr\Exceptions\MissingUserAgentException;
use Ekstremedia\LaravelYr\Services\GeocodingService;
use Ekstremedia\LaravelYr\Services\MoonService;
use Ekstremedia\LaravelYr\Services\SunService;
use Ekstremedia\LaravelYr\Services\WeatherHelper;
use Ekstremedia\LaravelYr\Services\YrWeatherService;
use Ekstremedia\LaravelYr\Tests\Support\FakeApis;
use Illuminate\Support\Facades\Http;

/*
 * MET Norway and Nominatim require a User-Agent that names the application and says how to reach
 * its owner; MET bans made-up ones. The package has no default to fall back on.
 */

/** Every call that goes out to MET or Nominatim. */
function everyCall(): array
{
    return [
        fn () => app(YrWeatherService::class)->getForecast(60, 10),
        fn () => app(YrWeatherService::class)->getNowcast(60, 10),
        fn () => app(GeocodingService::class)->geocode('Oslo'),
        fn () => app(GeocodingService::class)->reverseGeocode(60, 10),
        fn () => app(SunService::class)->getSunData(60, 10),
        fn () => app(MoonService::class)->getMoonData(60, 10),
    ];
}

it('builds every service without a User-Agent, so that nothing breaks before a call', function () {
    config()->set('yr.user_agent', null);

    foreach ([YrWeatherService::class, GeocodingService::class, SunService::class, MoonService::class, WeatherHelper::class] as $service) {
        expect(app($service))->toBeInstanceOf($service);
    }
});

it('sends nothing', function (?string $userAgent) {
    config()->set('yr.user_agent', $userAgent);
    Http::fake();

    foreach (everyCall() as $call) {
        expect($call)->toThrow(MissingUserAgentException::class, 'YR_USER_AGENT');
    }

    expect(FakeApis::$requests)->toBeEmpty();
    Http::assertNothingSent();
})->with([
    'unset' => [null],
    'empty' => [''],
    'blank' => ['   '],
    'the old default' => ['LaravelYr/1.0 (contact@example.com)'],
    'the old fallback' => ['Laravel-Yr/1.0 (contact@example.com)'],
    'the README example' => ['YourApp/1.0 (your.email@example.com)'],
    'a placeholder in capitals' => ['MyApp/1.0 (Contact@Example.com)'],
]);

it('sends the configured User-Agent with every request', function () {
    config()->set('yr.user_agent', 'MyWeather/1.0 (github.com/me/my-weather)');
    FakeApis::sunrise();

    foreach (everyCall() as $call) {
        expect($call())->not->toBeNull();
    }

    $sent = [
        ...array_map(fn ($request) => $request->getHeaderLine('User-Agent'), FakeApis::$requests),
        ...Http::recorded()->map(fn (array $exchange) => $exchange[0]->header('User-Agent')[0]),
    ];

    expect($sent)->toHaveCount(6)->each->toBe('MyWeather/1.0 (github.com/me/my-weather)');
});
