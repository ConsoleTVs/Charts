<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts;

use ConsoleTVs\Charts\Support\LivewireHookInjector;
use Illuminate\Foundation\Http\Events\RequestHandled;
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
     * Blade component namespace, when Livewire is installed (and
     * `charts.livewire.inject` is not false) listens for handled requests to
     * inject the `charts::livewire` hook into pages with Livewire components
     * ([LivewireHookInjector]) and, only when running
     * in the console, registers the `make:chart` command.
     *
     * Takes no arguments since 8.0 (the `Router` parameter was never used). An
     * app that extends this provider and overrides `boot(Router $router)` must
     * drop the parameter, see UPGRADE.md.
     *
     * Example:
     *
     *     // Called by Laravel; after boot, view('charts::chartjs.script', ['chart' => $chart]) resolves.
     *
     * @return void
     */
    public function boot(): void
    {
        $this->publishes([
            __DIR__.'/Config/charts.php' => config_path('charts.php'),
        ], 'charts_config');

        $this->loadViewsFrom(__DIR__.'/Views', 'charts');

        // Makes <x-charts::chart> resolve to Components\Chart (Laravel 12-13).
        Blade::componentNamespace('ConsoleTVs\\Charts\\Components', 'charts');

        // The tag allows `vendor:publish --tag=charts_views`; the paths also stay
        // part of the provider's own group (`vendor:publish --provider=...`).
        $this->publishes([
            __DIR__.'/Views' => resource_path('views/vendor/charts'),
        ], 'charts_views');

        // Like Livewire's own asset injection: put the morph hook of charts::livewire on every page with a
        // Livewire component, so a chart that only arrives in a later response still gets its script run.
        if (class_exists(\Livewire\Livewire::class) && config('charts.livewire.inject', true) !== false) {
            $this->app->make('events')->listen(RequestHandled::class, new LivewireHookInjector);
        }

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
    #[\Override]
    public function register(): void
    {
        $this->mergeConfigFrom(
            __DIR__.'/Config/charts.php',
            'charts'
        );
    }
}
