<?php

use Ekstremedia\LaravelYr\Services\GeocodingService;
use Ekstremedia\LaravelYr\Tests\Support\FakeApis;

beforeEach(function () {
    $this->service = app(GeocodingService::class);
});

it('finds an address and rounds its coordinates to the 4 decimals MET allows', function () {
    expect($this->service->geocode('Oslo, Norway'))
        ->toMatchArray(['latitude' => 59.9139, 'longitude' => 10.7522, 'display_name' => 'Oslo, Norway']);
});

it('names the place at some coordinates', function () {
    expect($this->service->reverseGeocode(59.9139, 10.7522))->toMatchArray(['display_name' => 'Oslo, Norway']);
});

it('asks Nominatim once for the same address', function () {
    $this->service->geocode('Oslo, Norway');
    $this->service->geocode('Oslo, Norway');

    expect(FakeApis::$requests)->toHaveCount(1);
});
