<?php

namespace ConsoleTVs\Charts\Tests;

use ConsoleTVs\Charts\ChartsServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Base test case booting a minimal Laravel application (Orchestra Testbench)
 * with the Charts service provider registered.
 */
abstract class TestCase extends Orchestra
{
    /**
     * Registers the package service provider in the Testbench application.
     *
     * @param \Illuminate\Foundation\Application $app
     *
     * @return array<int, class-string>
     */
    protected function getPackageProviders($app)
    {
        return [ChartsServiceProvider::class];
    }
}
