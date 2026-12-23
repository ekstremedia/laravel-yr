<?php

use Ekstremedia\LaravelYr\Tests\Support\FakeApis;
use Ekstremedia\LaravelYr\View\Components\MoonCard;
use Ekstremedia\LaravelYr\View\Components\SunriseCard;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    FakeApis::sunrise();
});

it('sunrise card component can be instantiated', function () {
    $component = new SunriseCard(
        latitude: 59.9139,
        longitude: 10.7522,
        location: 'Oslo, Norway'
    );

    expect($component)->toBeInstanceOf(SunriseCard::class);
    expect($component->latitude)->toBe(59.9139);
    expect($component->longitude)->toBe(10.7522);
    expect($component->location)->toBe('Oslo, Norway');
});

it('sunrise card component renders without errors', function () {
    $view = $this->blade('<x-yr-sunrise-card :latitude="59.9139" :longitude="10.7522" location="Oslo, Norway" />');
    $output = (string) $view;

    expect($output)->toContain('Sunrise & Sunset', '08:56', '13:41');
});

it('sunrise card component includes attribution', function () {
    $view = $this->blade('<x-yr-sunrise-card :latitude="59.9139" :longitude="10.7522" location="Oslo" />');
    $output = (string) $view;

    expect($output)->toContain('Norwegian Meteorological Institute');
});

it('moon card component can be instantiated', function () {
    $component = new MoonCard(
        latitude: 59.9139,
        longitude: 10.7522,
        location: 'Oslo, Norway'
    );

    expect($component)->toBeInstanceOf(MoonCard::class);
    expect($component->latitude)->toBe(59.9139);
    expect($component->longitude)->toBe(10.7522);
    expect($component->location)->toBe('Oslo, Norway');
});

it('moon card component renders without errors', function () {
    $view = $this->blade('<x-yr-moon-card :latitude="59.9139" :longitude="10.7522" location="Oslo, Norway" />');
    $output = (string) $view;

    expect($output)->toContain('Moon Phase', 'Full Moon', '12:10');
});

it('moon card component includes attribution', function () {
    $view = $this->blade('<x-yr-moon-card :latitude="59.9139" :longitude="10.7522" location="Oslo" />');
    $output = (string) $view;

    expect($output)->toContain('Norwegian Meteorological Institute');
});

it('sunrise card accepts date parameter', function () {
    $component = new SunriseCard(
        latitude: 59.9139,
        longitude: 10.7522,
        location: 'Oslo',
        date: '2025-12-25'
    );

    expect($component->date)->toBe('2025-12-25');
});

it('moon card accepts date parameter', function () {
    $component = new MoonCard(
        latitude: 59.9139,
        longitude: 10.7522,
        location: 'Oslo',
        date: '2025-12-25'
    );

    expect($component->date)->toBe('2025-12-25');
});

it('says so when MET cannot be reached', function (string $card, string $message) {
    Http::swap(new Factory);
    Http::fake(['*' => Http::response('', 503)]);

    expect((string) $this->blade("<x-yr-{$card}-card :latitude=\"60\" :longitude=\"10\" />"))->toContain($message);
})->with([
    'sunrise' => ['sunrise', 'Unable to load sunrise data'],
    'moon' => ['moon', 'Unable to load moon data'],
]);
