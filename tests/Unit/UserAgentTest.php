<?php

use Ekstremedia\LaravelYr\Exceptions\MissingUserAgentException;
use Ekstremedia\LaravelYr\Services\GeocodingService;
use Ekstremedia\LaravelYr\Services\MoonService;
use Ekstremedia\LaravelYr\Services\SunService;
use Ekstremedia\LaravelYr\Services\YrWeatherService;
use Illuminate\Support\Facades\Http;

it('refuses to build a service without a real user agent', function (string $service, ?string $userAgent) {
    config(['yr.user_agent' => $userAgent]);

    app($service);
})->with([
    YrWeatherService::class,
    GeocodingService::class,
    SunService::class,
    MoonService::class,
])->with([
    'unset' => [null],
    'empty' => [''],
    'blank' => ['   '],
    'the old default' => ['LaravelYr/1.0 (contact@example.com)'],
    'the old fallback' => ['Laravel-Yr/1.0 (contact@example.com)'],
    'the README example' => ['YourApp/1.0 (your.email@example.com)'],
    'a placeholder in capitals' => ['MyApp/1.0 (Contact@Example.com)'],
])->throws(MissingUserAgentException::class, 'YR_USER_AGENT');

it('sends the configured user agent to the sun and moon endpoint', function () {
    config(['yr.user_agent' => 'MyWeather/1.0 (github.com/me/my-weather)']);
    Http::fake(['api.met.no/*' => Http::response([])]);

    app(SunService::class)->getSunData(59.9139, 10.7522);
    app(MoonService::class)->getMoonData(59.9139, 10.7522);

    $sent = Http::recorded()->map(fn (array $pair) => $pair[0]->header('User-Agent'));

    expect($sent->all())->toBe(array_fill(0, 2, ['MyWeather/1.0 (github.com/me/my-weather)']));
});

it('gives the forecast and address clients the configured user agent', function (string $service) {
    config(['yr.user_agent' => 'MyWeather/1.0 (github.com/me/my-weather)']);

    $client = (new ReflectionProperty($service, 'client'))->getValue(app($service));

    expect($client->getConfig('headers')['User-Agent'])->toBe('MyWeather/1.0 (github.com/me/my-weather)');
})->with([YrWeatherService::class, GeocodingService::class]);
