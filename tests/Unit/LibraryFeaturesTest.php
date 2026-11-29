<?php

use ConsoleTVs\Charts\Classes\Apexcharts;
use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Classes\Billboard;
use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Frappe;
use ConsoleTVs\Charts\Classes\Fusioncharts;
use ConsoleTVs\Charts\Classes\Highcharts;
use ConsoleTVs\Charts\Classes\Lightweightcharts;

/*
|--------------------------------------------------------------------------
| Fluent feature methods (src/Features/<Lib>/{Chart,Dataset}.php)
|--------------------------------------------------------------------------
|
| Every public feature method is called on a fresh object and the resulting
| `options` array is snapshotted. A "#label" suffix in a key lets the same
| method be called several times with different arguments.
|
*/

$chartFeatures = [
    'Apexcharts' => [Apexcharts\Chart::class, [
        'title' => ['My title'],
        'displayLegend' => [false],
        'legendPosition' => ['right'],
        'displayAxes' => [false],
        'label' => ['Visits'],
        'stacked' => [true],
        'horizontal' => [],
        'horizontal#off' => [false],
        'toolbar' => [false],
        'curve' => ['smooth'],
        'colors' => [['#111111', '#222222']],
        'colors#collection' => [collect(['#111111'])],
    ]],
    'Billboard' => [Billboard\Chart::class, [
        'title' => ['My title'],
        'displayLegend' => [false],
        'legendPosition' => ['right'],
        'tooltip' => [false],
        'displayAxes' => [false],
        'label' => ['Visits'],
        'colors' => [['#111111', '#222222']],
        'colors#collection' => [collect(['#111111'])],
        'donut' => ['Visits'],
    ]],
    'Chartjs' => [Chartjs\Chart::class, [
        'minimalist' => [true],
        'minimalist#off' => [false],
        'displayLegend' => [false],
        'displayAxes' => [false],
        'displayAxes#strict' => [false, true],
        'barWidth' => [0.5],
        'horizontal' => [],
        'horizontal#off' => [false],
        'legendPosition' => ['bottom'],
        'title' => ['My title'],
        'title#custom' => ['My title', 20, '#000', 'normal', 'Arial'],
    ]],
    'Echarts' => [Echarts\Chart::class, [
        'displayLegend' => [false],
        'tooltip' => [false],
        'label' => ['Visits'],
        'minimalist' => [],
        'minimalist#off' => [false],
        'displayAxes' => [false],
        'export' => [],
        'export#custom' => [false, 'Save'],
        'title' => ['My title'],
        'title#custom' => ['My title', 20, '#000', false, 'Arial'],
    ]],
    'Frappe' => [Frappe\Chart::class, [
        'title' => ['My title'],
        'spaceRatio' => [],
        'spaceRatio#custom' => [0.5],
        'stacked' => [true],
        'isNavigable' => [true],
        'valuesOverPoints' => [true],
        'hideDots' => [true],
        'hideLine' => [true],
        'heatline' => [true],
    ]],
    'Fusioncharts' => [Fusioncharts\Chart::class, [
        'label' => ['Visits'],
        'title' => ['My title'],
        'title#custom' => ['My title', 20, '#000', false, 'Arial'],
        'subtitle' => ['My subtitle'],
        'subtitle#custom' => ['My subtitle', 10, '#000', false, 'Arial'],
        'export' => [true],
        'export#server' => [true, false],
    ]],
    'Lightweightcharts' => [Lightweightcharts\Chart::class, [
        'displayAxes' => [false],
        'displayGrid' => [false],
        'timeVisible' => [true],
        'layoutColors' => ['#131722', '#d1d4dc'],
    ]],
    'Highcharts' => [Highcharts\Chart::class, [
        'displayAxes' => [false],
        'displayLegend' => [false],
        'labelsRotation' => [45.0],
        'minimalist' => [],
        'minimalist#on' => [true],
        'label' => ['Visits'],
        'title' => ['My title'],
        'doughnut' => [],
        'doughnut#custom' => [70],
    ]],
];

foreach ($chartFeatures as $library => [$class, $calls]) {
    it("applies the {$library} chart feature methods", function () use ($class, $calls, $library) {
        $options = featureOptions(fn () => new $class, $calls);

        assertMatchesSnapshot(pretty($options), 'features/'.strtolower($library).'-chart');
    });
}

$datasetFeatures = [
    'Apexcharts' => [Apexcharts\Dataset::class, [
        'color' => ['#f00'],
    ]],
    'Billboard' => [Billboard\Dataset::class, [
        'color' => ['#f00'],
        'color#array' => [['#f00', '#0f0']],
        'color#collection' => [collect(['#f00'])],
        'axis' => ['y2'],
    ]],
    'Chartjs' => [Chartjs\Dataset::class, [
        'color' => ['#f00'],
        'color#array' => [['#f00', '#0f0']],
        'color#collection' => [collect(['#f00'])],
        'backgroundColor' => ['#f00'],
        'backgroundColor#collection' => [collect(['#f00'])],
        'fill' => [true],
        'lineTension' => [0.2],
        'dashed' => [],
        'dashed#custom' => [[1, 2]],
        'label' => ['Custom'],
    ]],
    'Echarts' => [Echarts\Dataset::class, [
        'color' => ['#f00'],
        'color#collection' => [collect(['#f00'])],
    ]],
    'Frappe' => [Frappe\Dataset::class, [
        'color' => ['#f00'],
    ]],
    'Fusioncharts' => [Fusioncharts\Dataset::class, [
        'color' => ['#f00'],
        'color#collection' => [collect(['#f00'])],
    ]],
    'Highcharts' => [Highcharts\Dataset::class, [
        'color' => ['#f00'],
        'color#collection' => [collect(['#f00'])],
    ]],
    'Lightweightcharts' => [Lightweightcharts\Dataset::class, [
        'color' => ['#f00'],
        'candleColors' => ['#0f0', '#f00'],
        'pane' => [1],
    ]],
];

foreach ($datasetFeatures as $library => [$class, $calls]) {
    it("applies the {$library} dataset feature methods", function () use ($class, $calls, $library) {
        $options = featureOptions(fn () => new $class('Users', 'line', [1]), $calls);

        assertMatchesSnapshot(pretty($options), 'features/'.strtolower($library).'-dataset');
    });
}

it('writes the Lightweight Charts color option that matches the series type', function (string $type, string $option) {
    $dataset = (new Lightweightcharts\Dataset('Price', $type, [1]))->color('#f00');

    expect($dataset->options)->toBe([$option => '#f00']);
})->with([
    ['line', 'color'],
    ['histogram', 'color'],
    ['area', 'lineColor'],
    ['baseline', 'topLineColor'],
]);

it('stores the Echarts theme on the chart rather than in the options', function () {
    $chart = new Echarts\Chart;

    expect($chart->theme('dark'))->toBe($chart)
        ->and($chart->theme)->toBe('dark');
});

it('lets feature methods compose with plain options()', function () {
    $chart = (new Chartjs\Chart)->displayLegend(false)->options(['plugins' => ['legend' => ['position' => 'top']]]);

    expect($chart->options['plugins']['legend'])->toBe(['display' => false, 'position' => 'top'])
        ->and($chart)->toBeInstanceOf(BaseChart::class);
});
