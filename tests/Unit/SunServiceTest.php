<?php

use Ekstremedia\LaravelYr\Services\SunService;
use Ekstremedia\LaravelYr\Tests\Support\FakeApis;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    FakeApis::sunrise();
    $this->service = new SunService;
});

it('asks MET with at most 4 decimals', function () {
    expect($this->service->getSunData(59.91398765, 10.75223456))->toHaveKeys(['sunrise', 'sunset', 'solar_noon']);

    Http::assertSent(fn ($request) => $request['lat'] == '59.914' && $request['lon'] == '10.7522');
});

it('formats time correctly', function () {
    $formatted = $this->service->formatTime('2025-11-14T08:08:00+00:00', 'H:i');

    expect($formatted)->toBe('08:08');
});

it('returns null for invalid time format', function () {
    $formatted = $this->service->formatTime('invalid-time');

    expect($formatted)->toBeNull();
});

it('handles null time in formatTime', function () {
    $formatted = $this->service->formatTime(null);

    expect($formatted)->toBeNull();
});

it('asks for the date and offset it is given', function () {
    $this->service->getSunData(60.0, 10.0, '2026-12-25', 2);

    Http::assertSent(fn ($request) => $request['date'] === '2026-12-25' && $request['offset'] === '+02:00');
});
