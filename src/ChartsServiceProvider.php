<?php

namespace ConsoleTVs\Charts;

use Illuminate\Routing\Router;
use Illuminate\Support\ServiceProvider;

class ChartsServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap the application services.
     *
     * The unused `$router` parameter is kept on purpose: removing it would be a
     * fatal signature mismatch for apps that extend this provider and override
     * `boot(Router $router)`. Drop it only in a major release.
     *
     * @param \Illuminate\Routing\Router $router
     *
     * @return void
     */
    public function boot(Router $router)
    {
        $this->publishes([
            __DIR__.'/Config/charts.php' => config_path('charts.php'),
        ], 'charts_config');

        $this->loadViewsFrom(__DIR__.'/Views', 'charts');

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
     * Register the application services.
     *
     * @return void
     */
    public function register()
    {
        $this->mergeConfigFrom(
            __DIR__.'/Config/charts.php',
            'charts'
        );
    }
}
