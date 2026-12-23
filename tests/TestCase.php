<?php

namespace Ekstremedia\LaravelYr\Tests;

class TestCase extends BareTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
    }

    protected function getEnvironmentSetUp($app): void
    {
        config()->set('yr.user_agent', 'LaravelYrTestSuite/1.0 (test@example.com)');
        config()->set('yr.cache_ttl', 3600);
        config()->set('cache.default', 'array');

        // Both are off by default; routes are registered at boot, so switch them on here.
        config()->set('yr.enable_api_routes', true);
        config()->set('yr.enable_demo_route', true);
    }
}
