<?php

use Ekstremedia\LaravelYr\Services\YrWeatherService;
use Ekstremedia\LaravelYr\Tests\Support\FakeApis;
use Ekstremedia\LaravelYr\View\Components\MoonCard;
use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Psr7\Response;
use Illuminate\Support\Facades\Http;

/** Binds a forecast with the given temperature by time. */
function forecastIs(array $steps, string $symbol = 'clearsky_day'): void
{
    $body = json_encode(FakeApis::forecast($steps, $symbol));
    $client = new Client(['handler' => HandlerStack::create(new MockHandler([new Response(200, [], $body)]))]);

    app()->instance(YrWeatherService::class, new YrWeatherService('test-agent', 3600, $client));
}

beforeEach(function () {
    $this->travelTo('2026-12-23 09:00:00 UTC');
    FakeApis::sunrise();
});

it('opens and closes the forecast days without any script', function () {
    forecastIs(['2026-12-23T09:00:00Z' => 1.0, '2026-12-24T09:00:00Z' => 2.0]);

    $html = (string) $this->blade('<x-yr-forecast-card :latitude="60" :longitude="10" />');

    expect($html)->not->toContain('<script')->not->toContain('x-data')
        ->and(substr_count($html, '<details class="day-row"'))->toBe(2)
        ->and(substr_count($html, '<details class="day-row" open>'))->toBe(1);
});

it('groups and labels the forecast in the application\'s timezone', function () {
    config()->set('app.timezone', 'Europe/Oslo');
    forecastIs(['2026-12-23T23:00:00Z' => 1.0]);

    $html = (string) $this->blade('<x-yr-forecast-card :latitude="60" :longitude="10" />');

    expect($html)->toContain('December 24, 2026')->toContain('>00:00<')->not->toContain('December 23, 2026');
});

it('leaves out the icon it does not have', function () {
    forecastIs(['2026-12-23T09:00:00Z' => 1.0], 'sharknado_day');

    $html = (string) $this->blade('<x-yr-weather-card :latitude="60" :longitude="10" />');

    expect($html)->toContain('1°C')->not->toContain('<img');
});

it('says when MET last updated the forecast', function () {
    forecastIs(['2026-12-23T09:00:00Z' => 1.0]);

    $html = (string) $this->blade('<x-yr-weather-card :latitude="60" :longitude="10" />');

    expect($html)->toContain('Updated 2 hours ago');
});

it('shows the sun and moon in the application\'s timezone', function (string $card, string $expected) {
    config()->set('app.timezone', 'Europe/Oslo');

    $html = (string) $this->blade("<x-yr-{$card}-card :latitude=\"60\" :longitude=\"10\" />");

    expect($html)->toContain($expected);
    // MET is asked for Oslo's day.
    Http::assertSent(fn ($request) => $request['offset'] === '+01:00');
})->with([
    'sunrise' => ['sunrise', '09:56'],
    'moonrise' => ['moon', '13:10'],
]);

it('keeps MET\'s times when a card is given an offset', function () {
    config()->set('app.timezone', 'Europe/Oslo');

    $html = (string) $this->blade('<x-yr-sunrise-card :latitude="60" :longitude="10" :offset="0" />');

    expect($html)->toContain('08:56')->not->toContain('09:56');
});

it('lights the moon the way it looks', function (float $phase, string $path, float $latitude = 60) {
    $card = new MoonCard(latitude: $latitude, longitude: 10);
    $card->moonData['moon_phase'] = $phase;

    expect($card->litPath())->toBe($path);
})->with([
    // Outer half circle, then the terminator: a half ellipse whose width is |cos(phase)|.
    'new: nothing' => [0.0, 'M 0 -1 A 1 1 0 0 1 0 1 A 1 1 0 0 0 0 -1'],
    'first quarter: the right half' => [90.0, 'M 0 -1 A 1 1 0 0 1 0 1 A 0 1 0 0 1 0 -1'],
    'full: everything' => [180.0, 'M 0 -1 A 1 1 0 0 0 0 1 A 1 1 0 0 0 0 -1'],
    'last quarter: the left half' => [270.0, 'M 0 -1 A 1 1 0 0 0 0 1 A 0 1 0 0 0 0 -1'],
    'south of the equator it is mirrored' => [90.0, 'M 0 -1 A 1 1 0 0 0 0 1 A 0 1 0 0 0 0 -1', -33.9],
]);

it('credits MET Norway on every card', function (string $card) {
    $html = (string) $this->blade("<x-yr-{$card}-card :latitude=\"60\" :longitude=\"10\" />");

    expect($html)->toContain('href="https://www.met.no/"', 'The Norwegian Meteorological Institute (MET Norway)');
})->with(['weather', 'forecast', 'sunrise', 'moon']);
