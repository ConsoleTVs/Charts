<?php

namespace ConsoleTVs\Charts\Tests;

use ConsoleTVs\Charts\ChartsServiceProvider;
use Livewire\LivewireServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

/**
 * Base test case booting a minimal Laravel application (Orchestra Testbench)
 * with the Charts and Livewire service providers registered (Livewire is a
 * dev dependency, used by tests/Feature/LivewireTest.php).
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
        return [LivewireServiceProvider::class, ChartsServiceProvider::class];
    }

    /**
     * Sets the application key, which Livewire's encrypted component
     * checksums need when a test renders a Livewire component.
     *
     * @param \Illuminate\Foundation\Application $app
     *
     * @return void
     */
    protected function defineEnvironment($app)
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('k', 32)));
    }
}
