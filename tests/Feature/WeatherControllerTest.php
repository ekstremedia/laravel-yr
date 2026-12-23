<?php

beforeEach(function () {
    // API routes are now automatically registered by the service provider
    config(['yr.enable_api_routes' => true]);
});

it('returns error for missing location parameters', function () {
    $response = $this->get('/api/weather/current');

    $response->assertStatus(400)
        ->assertJson([
            'error' => 'Missing location parameters',
        ]);
});

it('returns error for invalid coordinates', function () {
    $response = $this->get('/api/weather/current?lat=999&lon=999');

    $response->assertStatus(400)
        ->assertJsonPath('error', 'Invalid coordinates');
});

it('returns error for invalid latitude', function () {
    $response = $this->get('/api/weather/current?lat=-100&lon=10');

    $response->assertStatus(400);
});

it('returns error for invalid longitude', function () {
    $response = $this->get('/api/weather/current?lat=59&lon=200');

    $response->assertStatus(400);
});

it('validates altitude range', function () {
    $response = $this->get('/api/weather/current?lat=59.9139&lon=10.7522&altitude=10000');

    $response->assertStatus(400);
});

it('accepts valid coordinates', function () {
    $response = $this->get('/api/weather/current?lat=59.9139&lon=10.7522');

    $response->assertOk()->assertJsonPath('success', true);
});

it('accepts valid altitude parameter', function () {
    $response = $this->get('/api/weather/current?lat=59.9139&lon=10.7522&altitude=90');

    $response->assertOk()->assertJsonPath('success', true);
});

it('handles forecast endpoint', function () {
    $response = $this->get('/api/weather/forecast?lat=59.9139&lon=10.7522');

    $response->assertOk()->assertJsonPath('success', true);
});

it('treats an empty altitude as none', function () {
    $this->get('/api/weather/current?lat=59.9139&lon=10.7522&altitude=')
        ->assertOk()
        ->assertJsonPath('data.location.altitude', null);
});
