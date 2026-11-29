<?php

declare(strict_types=1);

namespace Workbench\App\Providers;

use Illuminate\Support\ServiceProvider;

/**
 * Wires the demo app of the end-to-end tests: its views (namespace `workbench`)
 * and its routes. Registered from `testbench.yaml`, so it only exists when
 * `vendor/bin/testbench serve` runs; it is not part of the published package.
 */
class WorkbenchServiceProvider extends ServiceProvider
{
    /**
     * Loads `workbench/resources/views` as the `workbench::` view namespace and
     * `workbench/routes/web.php` with the `web` middleware (sessions and CSRF,
     * which Livewire's update requests need).
     */
    public function boot(): void
    {
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'workbench');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');
    }
}
