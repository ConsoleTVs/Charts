<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;

/**
 * Laravel service provider of the package, auto discovered through
 * `composer.json` (`extra.laravel.providers`).
 *
 * It merges the `charts` config, registers the `charts::` Blade view
 * namespace the chart views are loaded from, registers the `charts` Blade
 * component namespace (`<x-charts::chart :chart="$chart" />`), makes the config and views
 * publishable, and registers the `make:chart` command in the console.
 *
 * Example:
 *
 *     php artisan vendor:publish --tag=charts_config
 *     php artisan vendor:publish --tag=charts_views  # copies the views to resources/views/vendor/charts
 *
 * @see Commands\ChartsCommand
 */
class ChartsServiceProvider extends ServiceProvider
{
    /**
     * Boots the package: publish groups, the view namespace and the command.
     *
     * Registers the `charts_config` and `charts_views` publish tags, loads the
     * views under the `charts` namespace (a published copy in
     * `resources/views/vendor/charts` overrides them), registers the `charts`
     * Blade component namespace and, only when running
     * in the console, registers the `make:chart` command.
     *
     * The unused `$router` parameter is kept on purpose: removing it would be a
     * fatal signature mismatch for apps that extend this provider and override
     * `boot(Router $router)`. Drop it only in a major release.
     *
     * Example:
     *
     *     // Called by Laravel; after boot, view('charts::chartjs.script', ['chart' => $chart]) resolves.
     *
     * @param \Illuminate\Routing\Router $router Unused; kept for signature compatibility.
     *
     * @return void
     */
    public function boot(Router $router): void
    {
        $this->publishes([
            __DIR__.'/Config/charts.php' => config_path('charts.php'),
        ], 'charts_config');

        $this->loadViewsFrom(__DIR__.'/Views', 'charts');

        // Makes <x-charts::chart> resolve to Components\Chart (Laravel 11-13).
        Blade::componentNamespace('ConsoleTVs\\Charts\\Components', 'charts');

        // The tag allows `vendor:publish --tag=charts_views`; the paths also stay
        // part of the provider's own group (`vendor:publish --provider=...`).
        $this->publishes([
            __DIR__.'/Views' => resource_path('views/vendor/charts'),
        ], 'charts_views');

        if ($this->app->runningInConsole()) {
            $this->commands([
                \ConsoleTVs\Charts\Commands\ChartsCommand::class,
            ]);
        }
    }

    /**
     * Registers the package bindings: merges `src/Config/charts.php` into the
     * `charts` config key, so `config('charts.default_library')` works even
     * when the config file was never published and an app's own
     * `config/charts.php` overrides single keys.
     *
     * Example:
     *
     *     // Called by Laravel before boot();
     *     config('charts.default_library'); // "Chartjs"
     *
     * @return void
     */
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/Config/charts.php',
            'charts'
        );
    }
}
