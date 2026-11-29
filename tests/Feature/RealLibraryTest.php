<?php

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Frappe;
use ConsoleTVs\Charts\Classes\Fusioncharts;
use ConsoleTVs\Charts\Classes\Highcharts;

/*
|--------------------------------------------------------------------------
| Rendered scripts against the REAL JavaScript libraries
|--------------------------------------------------------------------------
|
| Renders a script() for each library, runs it with Node + jsdom against the
| actual Chart.js 4, ECharts 6, Frappe Charts 2, FusionCharts 4 and Highcharts 13
| installed from tests/js/package.json, and asserts on the chart the library
| built (tests/js/real.js). This is what proves that the option names the PHP
| helpers write still exist in the pinned library major.
|
| Locally the tests skip when Node or tests/js/node_modules is missing (run
| `npm ci --prefix tests/js`). Setting CHARTS_REQUIRE_JS=1, as CI does, turns the
| skip into a failure so a broken setup can never pass silently.
|
*/

/**
 * Renders the chart's script, runs tests/js/real.js on it and fails with the
 * Node output when an assertion or the library throws.
 */
$runReal = function (string $library, string $scenario, BaseChart $chart, ?string $payloads = null): void {
    $requireJs = getenv('CHARTS_REQUIRE_JS') === '1';
    $ready = is_dir(__DIR__.'/../js/node_modules');
    exec('node --version 2>&1', $output, $code);
    if ($code !== 0 || !$ready) {
        $requireJs
            ? test()->fail('CHARTS_REQUIRE_JS=1 but node or tests/js/node_modules is missing (npm ci --prefix tests/js)')
            : test()->markTestSkipped('node or tests/js/node_modules is missing');

        return;
    }

    preg_match_all('#<script[^>]*>(.*?)</script>#s', $chart->script()->render(), $matches);
    $file = tempnam(sys_get_temp_dir(), 'chart').'.js';
    file_put_contents($file, implode("\n", $matches[1]));
    $payloadsFile = $payloads === null ? null : tempnam(sys_get_temp_dir(), 'payloads');
    $payloads === null || file_put_contents($payloadsFile, $payloads);
    $output = [];
    exec(
        'node '.escapeshellarg(__DIR__.'/../js/real.js').' '.$library.' '.escapeshellarg($file).' '.$scenario
        .($payloadsFile === null ? '' : ' '.escapeshellarg($payloadsFile)).' 2>&1',
        $output,
        $code
    );
    unlink($file);
    $payloadsFile === null || unlink($payloadsFile);

    expect($code)->toBe(0, implode("\n", $output));
};

/** @var array<string, array{string, string, Closure(BaseChart): void}> $scenarios */
$scenarios = [
    'Chart.js default options' => ['chartjs', 'default', fn (BaseChart $chart) => null],
    'Chart.js helpers' => ['chartjs', 'features', function (Chartjs\Chart $chart) {
        $chart->title('Sales', 18, '#333', 'normal')->legendPosition('bottom')->displayLegend(false)
            ->displayAxes(false)->horizontal()->barWidth(0.5);
        $chart->datasets[0]->color('#3490DC')->lineTension(0.3);
    }],
    'Chart.js radial axes' => ['chartjs', 'radial', function (Chartjs\Chart $chart) {
        $chart->datasets = [];
        $chart->dataset('Users', 'radar', [1, 2, 3]);
        $chart->displayAxes(false, true);
    }],
    'ECharts default options' => ['echarts', 'default', fn (BaseChart $chart) => null],
    'ECharts helpers' => ['echarts', 'features', function (Echarts\Chart $chart) {
        $chart->title('Sales', 18, '#333', false)->displayLegend(false)->tooltip(false)->label('Visits')->export();
        $chart->datasets[0]->color('#3490DC');
    }],
    'ECharts v5 theme' => ['echarts', 'theme', fn (Echarts\Chart $chart) => $chart->theme('v5')],
    'Frappe default options' => ['frappe', 'default', fn (BaseChart $chart) => null],
    'Frappe helpers' => ['frappe', 'features', fn (Frappe\Chart $chart) => $chart->title('Sales')->stacked(true)
        ->hideDots(true)->hideLine(true)->isNavigable(true)->valuesOverPoints(true)],
    'FusionCharts default options' => ['fusioncharts', 'default', fn (BaseChart $chart) => null],
    'FusionCharts helpers' => ['fusioncharts', 'features', fn (Fusioncharts\Chart $chart) => $chart->title('Sales')
        ->subtitle('2024')->label('Visits')],
    'Highcharts default options' => ['highcharts', 'default', fn (BaseChart $chart) => null],
    'Highcharts helpers' => ['highcharts', 'features', fn (Highcharts\Chart $chart) => $chart->title('Sales')
        ->displayLegend(false)->displayAxes(false)->label('Visits')->labelsRotation(45)],
    'Highcharts doughnut' => ['highcharts', 'pie', function (Highcharts\Chart $chart) {
        $chart->datasets = [];
        $chart->dataset('Share', 'pie', [1, 2, 3]);
        $chart->doughnut(70);
    }],
];

$classes = [
    'chartjs' => Chartjs\Chart::class,
    'echarts' => Echarts\Chart::class,
    'frappe' => Frappe\Chart::class,
    'fusioncharts' => Fusioncharts\Chart::class,
    'highcharts' => Highcharts\Chart::class,
];

foreach ($scenarios as $name => [$library, $scenario, $configure]) {
    it("runs the {$name} against the real library", function () use ($runReal, $classes, $library, $scenario, $configure) {
        $chart = makeChart($classes[$library]);
        $configure($chart);
        $runReal($library, $scenario, $chart);
    });
}

// API mode: the script fetches the initial payload, then <id>_refresh() fetches
// a second one with other labels and a single dataset, which must replace both.
foreach ($classes as $library => $class) {
    it("loads and refreshes the {$library} chart in API mode against the real library", function () use ($runReal, $class, $library) {
        $replacement = new $class;
        $replacement->labels(['Apr', 'May']);
        $replacement->dataset('Users', 'line', [5, 6]);
        $payloads = '['.makeChart($class)->apiWithLabels().','.$replacement->apiWithLabels().']';

        $runReal($library, 'default', makeChart($class)->load('/api/chart-data'), $payloads);
    });
}
