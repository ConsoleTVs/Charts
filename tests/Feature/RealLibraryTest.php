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
| Rendered scripts against the REAL JavaScript libraries
|--------------------------------------------------------------------------
|
| Renders a script() for each library, runs it with Node + jsdom against the
| actual Chart.js 4, ECharts 6, Frappe Charts 2, FusionCharts 4, Highcharts 13,
| Billboard.js 4, ApexCharts 8 and Lightweight Charts 5 installed from tests/js/package.json, and asserts on the chart the library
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

/**
 * Gives a Lightweight Charts chart real dates as labels (it parses them as the
 * time of each point), one line series and one candlestick series.
 */
$ohlc = function (Lightweightcharts\Chart $chart) {
    $chart->datasets = [];
    $chart->labels(['2025-01-02', '2025-01-03', '2025-01-06']);
    $chart->dataset('Close', 'line', [1, 2, 3]);
    $chart->dataset('Price', 'candlestick', [[100, 104, 99, 101], [101, 105, 100, 104], [104, 106, 101, 102]]);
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
    'Billboard default options' => ['billboard', 'default', fn (BaseChart $chart) => null],
    'Billboard helpers' => ['billboard', 'features', function (Billboard\Chart $chart) {
        $chart->title('Sales')->displayLegend(false)->legendPosition('right')->tooltip(false)->displayAxes(false)
            ->label('Visits')->colors(['#111111', '#222222']);
        $chart->datasets[0]->color('#3490DC');
        $chart->datasets[1]->axis('y2');
    }],
    'Billboard donut' => ['billboard', 'donut', function (Billboard\Chart $chart) {
        $chart->datasets = [];
        $chart->dataset('Share', 'donut', [1, 2, 3])->color(['#111111', '#222222', '#333333']);
        $chart->donut('Visits');
    }],
    'ApexCharts default options' => ['apexcharts', 'default', fn (BaseChart $chart) => null],
    'ApexCharts helpers' => ['apexcharts', 'features', function (Apexcharts\Chart $chart) {
        $chart->title('Sales')->displayLegend(false)->legendPosition('right')->displayAxes(false)->label('Visits')
            ->stacked(true)->toolbar(false)->curve('smooth')->colors(['#111111', '#222222']);
        $chart->datasets[0]->color('#3490DC');
    }],
    'ApexCharts bar chart' => ['apexcharts', 'bar', fn (Apexcharts\Chart $chart) => $chart->type('bar')->horizontal()],
    'ApexCharts donut' => ['apexcharts', 'donut', function (Apexcharts\Chart $chart) {
        $chart->datasets = [];
        $chart->dataset('Share', 'donut', [1, 2, 3]);
    }],
    'Lightweight Charts default options' => ['lightweightcharts', 'default', $ohlc],
    'Lightweight Charts helpers' => ['lightweightcharts', 'features', function (Lightweightcharts\Chart $chart) use ($ohlc) {
        $ohlc($chart);
        $chart->displayAxes(false)->displayGrid(false)->timeVisible(true)->layoutColors('#131722', '#d1d4dc');
        $chart->datasets[0]->color('#3490DC');
        $chart->datasets[1]->candleColors('#26a69a', '#ef5350');
        $chart->dataset('Volume', 'histogram', [10, 20, 30])->pane(1);
    }],
    'Lightweight Charts every series type' => ['lightweightcharts', 'types', function (Lightweightcharts\Chart $chart) {
        $chart->datasets = [];
        $chart->labels(['2025-01-02', '2025-01-03']);
        foreach (['area', 'bar', 'baseline', 'histogram'] as $type) {
            $chart->dataset($type, $type, $type === 'bar' ? [[1, 2, 0, 1], [1, 3, 1, 2]] : [1, 2]);
        }
    }],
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
    'billboard' => Billboard\Chart::class,
    'apexcharts' => Apexcharts\Chart::class,
    'lightweightcharts' => Lightweightcharts\Chart::class,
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
    it("loads and refreshes the {$library} chart in API mode against the real library", function () use ($runReal, $class, $library, $ohlc) {
        // Lightweight Charts needs real dates as labels; the others take any text.
        $first = makeChart($class);
        $labels = ['Apr', 'May'];
        if ($library === 'lightweightcharts') {
            $ohlc($first);
            $labels = ['2025-02-03', '2025-02-04'];
        }
        $replacement = new $class;
        $replacement->labels($labels);
        $replacement->dataset('Users', 'line', [5, 6]);
        $payloads = '['.$first->apiWithLabels().','.$replacement->apiWithLabels().']';

        $runReal($library, 'default', $first->load('/api/chart-data'), $payloads);
    });
}

// Live updates: a window `charts:update` event (what a Livewire component's dispatch() emits) with
// $replacement->updatePayload() replaces labels and datasets of the rendered chart, and an event for another
// chart id is ignored.
foreach ($classes as $library => $class) {
    it("updates the {$library} chart from a charts:update event against the real library", function () use ($runReal, $class, $library, $ohlc) {
        $first = makeChart($class);
        $labels = ['Apr', 'May'];
        if ($library === 'lightweightcharts') {
            $ohlc($first);
            $labels = ['2025-02-03', '2025-02-04'];
        }
        $replacement = new $class;
        $replacement->labels($labels);
        $replacement->dataset('Users', 'line', [5, 6]);

        $runReal($library, 'default', $first, '['.json_encode($replacement->updatePayload()).']');
    });
}
