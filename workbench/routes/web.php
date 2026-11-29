<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use Workbench\App\Livewire\Dashboard;
use Workbench\App\Livewire\Late;
use Workbench\App\Livewire\Other;
use Workbench\App\Support\Demo;

// Routes of the end-to-end demo app. Every page takes the library key (`chartjs`, `echarts`, ...) in the URL.
// The `web` group gives them sessions and CSRF, which Livewire needs.
Route::middleware('web')->group(function () {
    // Serves the installed npm libraries (tests/js/node_modules), so the tests never touch a CDN.
    Route::get('/vendor-js/{path}', function (string $path) {
        $root = realpath(__DIR__.'/../../tests/js/node_modules');
        $file = realpath($root.'/'.$path);
        abort_unless($file !== false && str_starts_with($file, $root.DIRECTORY_SEPARATOR) && is_file($file), 404);

        return response()->file($file, ['Content-Type' => str_ends_with($file, '.css') ? 'text/css' : 'text/javascript']);
    })->where('path', '.*');

    // Plain page: container() and script() echoed by hand; ?api=1 loads the data over HTTP instead.
    Route::get('/plain/{lib}', function (string $lib) {
        $chart = Demo::chart($lib, 'c1', 1, request()->boolean('api') ? url("/api/{$lib}?set=1") : null);

        return view('workbench::plain', ['chart' => $chart]);
    });

    // What a controller returns for an API chart: the datasets with the labels, in the library's format.
    Route::get('/api/{lib}', fn (string $lib) => response(Demo::chart($lib, 'c1', (int) request('set', 1))->apiWithLabels(), 200, ['Content-Type' => 'application/json']));

    // What Livewire's `dispatch('charts:update', ...)` carries, so a test can fire the browser event itself.
    Route::get('/payload/{lib}', fn (string $lib) => response()->json(Demo::chart($lib, 'c1', (int) request('set', 1))->updatePayload()));

    // Two pages with cross-document view transitions enabled, linking to each other.
    Route::get('/vt/{lib}/{page}', function (string $lib, int $page) {
        return view('workbench::transition', ['chart' => Demo::chart($lib, "vt{$page}"), 'page' => $page]);
    })->whereIn('page', [1, 2]);

    // Livewire pages: a dashboard with every scenario, and a second page to wire:navigate to.
    Route::get('/livewire/{lib}/a', Dashboard::class);
    Route::get('/livewire/{lib}/b', Other::class);
    Route::get('/livewire/{lib}/late', Late::class);
});
