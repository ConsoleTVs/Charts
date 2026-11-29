<?php

/*
|--------------------------------------------------------------------------
| Rendered HTML snapshots
|--------------------------------------------------------------------------
|
| Renders container() and script() for every library, with inline data and
| with load($url) API mode, and compares them byte for byte to the stored
| snapshots. See tests/Support/snapshot.php for how to update them.
|
*/

foreach (chartLibraries() as $library => [$class, $view]) {
    $file = strtolower($library);

    it("renders the {$library} container", function () use ($class, $file) {
        assertMatchesSnapshot(makeChart($class)->container()->render(), "render/{$file}-container");
    });

    it("renders the {$library} script with inline data", function () use ($class, $file) {
        assertMatchesSnapshot(makeChart($class)->script()->render(), "render/{$file}-script-inline");
    });

    it("renders the {$library} script in API mode", function () use ($class, $file) {
        $chart = makeChart($class)->load('/api/chart-data');

        assertMatchesSnapshot($chart->script()->render(), "render/{$file}-script-api");
    });

    it("renders the {$library} script in API mode without datasets", function () use ($class, $file) {
        $chart = new $class;
        $chart->id = TEST_CHART_ID;
        $chart->load('/api/chart-data');

        assertMatchesSnapshot($chart->script()->render(), "render/{$file}-script-api-no-datasets");
    });

    it("renders the {$library} container with a custom size and no loader", function () use ($class, $file) {
        $chart = makeChart($class)->height(250)->width(500)->loader(false)->loaderColor('#ff0000');

        assertMatchesSnapshot($chart->container()->render(), "render/{$file}-container-custom");
    });
}

it('resolves the container and script views from the charts:: namespace', function () {
    foreach (chartLibraries() as [$class, $view]) {
        $chart = makeChart($class);

        expect($chart->container)->toBe("charts::{$view}.container")
            ->and($chart->script)->toBe("charts::{$view}.script")
            ->and(view()->exists($chart->container))->toBeTrue()
            ->and(view()->exists($chart->script))->toBeTrue();
    }
});

it('renders the loader partial', function () {
    $chart = makeChart(ConsoleTVs\Charts\Classes\Chartjs\Chart::class);

    assertMatchesSnapshot(view('charts::loader', ['chart' => $chart])->render(), 'render/loader');
});

it('renders the init partial for inline data and API mode', function () {
    $chart = makeChart(ConsoleTVs\Charts\Classes\Chartjs\Chart::class);

    assertMatchesSnapshot(view('charts::init', ['chart' => $chart])->render(), 'render/init-inline');
    assertMatchesSnapshot(view('charts::init', ['chart' => $chart->load('/api/chart-data')])->render(), 'render/init-api');
});

it('renders the chartjs script with plugin views included', function () {
    $chart = makeChart(ConsoleTVs\Charts\Classes\Chartjs\Chart::class);
    $chart->pluginsViews = ['demo' => 'charts::loader'];
    $chart->plugins(['demo']);

    expect($chart->script()->render())->toContain('id="'.TEST_CHART_ID.'_loader"')
        ->and($chart->formatPlugins(true))->toBe('[demo]');
});
