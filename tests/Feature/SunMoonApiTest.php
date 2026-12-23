<?php

use Ekstremedia\LaravelYr\Tests\Support\FakeApis;
use Illuminate\Support\Facades\Http;

beforeEach(function () {
    FakeApis::sunrise();
});

it('sun endpoint returns sunrise and sunset data', function () {
    $response = $this->get('/api/weather/sun?lat=59.9139&lon=10.7522');

    $response->assertOk()->assertJsonPath('success', true);

    $data = $response->json('data.sun');
    expect($data)->toHaveKeys(['sunrise', 'sunset', 'solar_noon', 'solar_midnight', 'daylight_duration']);
});

it('sun endpoint validates coordinates', function () {
    $response = $this->get('/api/weather/sun?lat=invalid&lon=10.7522');

    $response->assertStatus(400);
    $response->assertJson([
        'error' => 'Invalid coordinates',
    ]);
});

it('sun endpoint requires location parameters', function () {
    $response = $this->get('/api/weather/sun');

    $response->assertStatus(400);
    $response->assertJson([
        'error' => 'Missing location parameters',
    ]);
});

it('moon endpoint returns moon phase and rise/set data', function () {
    $response = $this->get('/api/weather/moon?lat=59.9139&lon=10.7522');

    $response->assertOk()->assertJsonPath('success', true);

    $data = $response->json('data.moon');
    expect($data)->toHaveKeys(['moonrise', 'moonset', 'moon_phase', 'phase_name', 'phase_emoji', 'high_moon', 'low_moon']);
});

it('moon endpoint validates coordinates', function () {
    $response = $this->get('/api/weather/moon?lat=invalid&lon=10.7522');

    $response->assertStatus(400);
    $response->assertJson([
        'error' => 'Invalid coordinates',
    ]);
});

it('moon endpoint requires location parameters', function () {
    $response = $this->get('/api/weather/moon');

    $response->assertStatus(400);
    $response->assertJson([
        'error' => 'Missing location parameters',
    ]);
});

it('sun endpoint has named route', function () {
    expect(route('yr.api.sun', ['lat' => 60, 'lon' => 10]))->toContain('/api/weather/sun');
});

it('moon endpoint has named route', function () {
    expect(route('yr.api.moon', ['lat' => 60, 'lon' => 10]))->toContain('/api/weather/moon');
});

it('passes a date and offset on to MET', function (string $body) {
    $this->get("/api/weather/{$body}?lat=59.9139&lon=10.7522&date=2025-12-25&offset=2")->assertOk();

    Http::assertSent(fn ($request) => $request['date'] === '2025-12-25' && $request['offset'] === '+02:00');
})->with(['sun', 'moon']);

it('refuses a date or offset MET would not take, without asking MET', function (string $body, string $query) {
    foreach (['lat=59.9139&lon=10.7522', 'address=Oslo'] as $place) {
        $this->get("/api/weather/{$body}?{$place}&{$query}")
            ->assertStatus(400)
            ->assertJsonPath('error', 'Invalid date or offset');
    }

    expect(FakeApis::$requests)->toBeEmpty();
    Http::assertNothingSent();
})->with(['sun', 'moon'])->with(['date=tomorrow', 'date=2026-13-01', 'offset=15', 'offset=half']);
