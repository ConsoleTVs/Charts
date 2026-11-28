<?php

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Classes\C3;
use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Frappe;
use ConsoleTVs\Charts\Classes\Fusioncharts;
use ConsoleTVs\Charts\Classes\Highcharts;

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
    'C3' => [C3\Chart::class, [
        'legend' => [false],
        'grid' => [true],
        'tooltip' => [false],
    ]],
    'Chartjs' => [Chartjs\Chart::class, [
        'minimalist' => [true],
        'minimalist#off' => [false],
        'displayLegend' => [false],
        'displayAxes' => [false],
        'displayAxes#strict' => [false, true],
        'barWidth' => [0.5],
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
    'C3' => [C3\Dataset::class, []],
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
];

foreach ($datasetFeatures as $library => [$class, $calls]) {
    it("applies the {$library} dataset feature methods", function () use ($class, $calls, $library) {
        $options = featureOptions(fn () => new $class('Users', 'line', [1]), $calls);

        assertMatchesSnapshot(pretty($options), 'features/'.strtolower($library).'-dataset');
    });
}

it('stores the Echarts theme on the chart rather than in the options', function () {
    $chart = new Echarts\Chart;

    expect($chart->theme('dark'))->toBe($chart)
        ->and($chart->theme)->toBe('dark');
});

it('lets feature methods compose with plain options()', function () {
    $chart = (new Chartjs\Chart)->displayLegend(false)->options(['legend' => ['position' => 'top']]);

    expect($chart->options['legend'])->toBe(['display' => false, 'position' => 'top'])
        ->and($chart)->toBeInstanceOf(BaseChart::class);
});
