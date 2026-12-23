<?php

namespace Ekstremedia\LaravelYr\Tests;

use Ekstremedia\LaravelYr\Services\GeocodingService;
use Ekstremedia\LaravelYr\Services\YrWeatherService;
use Ekstremedia\LaravelYr\Tests\Support\FakeApis;
use Illuminate\Support\Facades\Http;

/**
 * The package as most tests want it: configured, with its public routes on, and with MET and
 * Nominatim answered by FakeApis.
 */
abstract class TestCase extends BareTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // The sun and moon go through Laravel's HTTP client: anything a test has not faked fails.
        Http::preventStrayRequests();

        // The forecast and the geocoding go through Guzzle: hand them clients that answer here.
        FakeApis::$requests = [];
        $this->app->singleton(YrWeatherService::class, fn () => new YrWeatherService(
            config('yr.user_agent'),
            (int) config('yr.cache_ttl'),
            FakeApis::client(),
            (int) config('yr.nowcast_cache_ttl'),
        ));
        $this->app->singleton(GeocodingService::class, fn () => new GeocodingService(
            config('yr.user_agent'),
            FakeApis::client(),
        ));
    }

    protected function getEnvironmentSetUp($app): void
    {
        // Setup default configuration for testing
        $app['config']->set('yr.user_agent', 'LaravelYrTestSuite/1.0 (test@example.com)');
        $app['config']->set('yr.cache_ttl', 3600);
        $app['config']->set('cache.default', 'array');

        // Both are off by default; on here because routes are registered when the app boots.
        $app['config']->set('yr.enable_api_routes', true);
        $app['config']->set('yr.enable_demo_route', true);
    }
}
