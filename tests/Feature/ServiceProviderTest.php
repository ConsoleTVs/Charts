<?php

use ConsoleTVs\Charts\ChartsServiceProvider;
use ConsoleTVs\Charts\Commands\ChartsCommand;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\ServiceProvider;

// Covers ChartsServiceProvider: config merging, the charts:: view namespace,
// the publish tags and the registration of the make:chart command.

it('merges the default configuration', function () {
    expect(config('charts'))->toBe(['default_library' => 'Chartjs', 'livewire' => ['inject' => true]]);
});

it('registers the charts:: view namespace', function () {
    expect(view()->exists('charts::init'))->toBeTrue()
        ->and(view()->exists('charts::loader'))->toBeTrue()
        ->and(view()->exists('charts::chartjs.container'))->toBeTrue()
        ->and(view()->exists('charts::unknown.container'))->toBeFalse();
});

it('registers the make:chart command when running in console', function () {
    expect(Artisan::all())->toHaveKey('make:chart')
        ->and(Artisan::all()['make:chart'])->toBeInstanceOf(ChartsCommand::class);
});

it('publishes the config and the views', function () {
    $config = ServiceProvider::pathsToPublish(ChartsServiceProvider::class, 'charts_config');
    $all = ServiceProvider::pathsToPublish(ChartsServiceProvider::class);

    expect(array_keys($config))->toHaveCount(1)
        ->and(basename(array_key_first($config)))->toBe('charts.php')
        ->and(array_map('basename', array_keys($all)))->toContain('charts.php', 'Views');
});

it('publishes the views under the charts_views tag', function () {
    $views = ServiceProvider::pathsToPublish(ChartsServiceProvider::class, 'charts_views');

    expect(array_map('basename', array_keys($views)))->toBe(['Views'])
        ->and(array_values($views)[0])->toEndWith('views/vendor/charts');
});
