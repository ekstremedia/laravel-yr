<?php

namespace Ekstremedia\LaravelYr\Tests;

use Ekstremedia\LaravelYr\YrServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/** The package as an application gets it: installed, with nothing configured. */
abstract class BareTestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            YrServiceProvider::class,
        ];
    }
}
