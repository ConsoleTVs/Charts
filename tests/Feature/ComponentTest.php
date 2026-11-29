<?php

use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use Illuminate\Support\Facades\Blade;

// Covers the <x-charts::chart> Blade component: it prints the container and the script of every library inside a
// wire:ignore wrapper, merges extra attributes, and leaves container()/script() output untouched.

foreach (chartLibraries() as $library => [$class, $view]) {
    it("renders the {$library} container and script through the component", function () use ($class) {
        $chart = makeChart($class);
        $html = Blade::render('<x-charts::chart :chart="$chart" />', ['chart' => $chart]);

        expect($html)->toContain($chart->container()->render())
            ->and($html)->toContain($chart->script()->render())
            ->and($html)->toStartWith('<div wire:ignore ');
    });
}

it('includes the Livewire hook script when Livewire is installed', function () {
    $html = Blade::render('<x-charts::chart :chart="$chart" />', ['chart' => makeChart(Chartjs\Chart::class)]);

    expect($html)->toContain('window.chartsLivewire')->and($html)->toContain("Livewire.hook('morph.added'");
});

it('merges the extra attributes onto the wrapper', function () {
    $chart = makeChart(Chartjs\Chart::class);
    $html = Blade::render(
        '<x-charts::chart :chart="$chart" class="rounded p-4" style="width: 50%" data-kind="sales" />',
        ['chart' => $chart]
    );

    expect($html)->toContain('<div wire:ignore data-charts class="rounded p-4" style="width: 50%" data-kind="sales">');
});

it('renders a chart that loads its data from an API without datasets', function () {
    $chart = (new Echarts\Chart)->id('remote')->load('/api/sales');
    $html = Blade::render('<x-charts::chart :chart="$chart" />', ['chart' => $chart]);

    expect($html)->toContain('id="remote"')->toContain('var remote_api_url = "/api/sales";');
});

it('registers the component under the charts namespace', function () {
    expect(Blade::getClassComponentNamespaces())->toHaveKey('charts');
});
