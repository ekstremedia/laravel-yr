<?php

use Illuminate\Support\Facades\Route;

it('has no user agent until the application gives one, and still boots', function () {
    expect(config('yr.user_agent'))->toBeNull();

    // Commands such as vendor:publish must keep working before it is set.
    $this->artisan('list')->assertExitCode(0);
});

it('registers no routes until the application asks for them', function () {
    foreach (['yr.demo', 'yr.api.current', 'yr.api.forecast', 'yr.api.sun', 'yr.api.moon'] as $name) {
        expect(Route::has($name))->toBeFalse();
    }

    $this->get('/yr')->assertNotFound();
    $this->get('/api/weather/current?lat=60&lon=10')->assertNotFound();
});
