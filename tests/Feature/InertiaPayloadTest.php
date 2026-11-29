<?php

use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;

// Covers the docs-snippets/render-chart.mjs helper: the JSON of $chart->toArray() (what an Inertia prop carries)
// is drawn with the REAL Chart.js 4 and ECharts 6 in jsdom, then updated with a second payload.
// Skips locally without node or tests/js/node_modules; CHARTS_REQUIRE_JS=1 (CI) turns the skip into a failure.

foreach ([Chartjs\Chart::class => 'chartjs', Echarts\Chart::class => 'echarts'] as $class => $library) {
    it("draws the toArray() payload of a {$library} chart with render-chart.mjs", function () use ($class, $library) {
        $ready = is_dir(__DIR__.'/../js/node_modules');
        exec('node --version 2>&1', $output, $code);
        if ($code !== 0 || !$ready) {
            getenv('CHARTS_REQUIRE_JS') === '1'
                ? test()->fail('CHARTS_REQUIRE_JS=1 but node or tests/js/node_modules is missing (npm ci --prefix tests/js)')
                : test()->markTestSkipped('node or tests/js/node_modules is missing');

            return;
        }

        $first = makeChart($class);
        $second = (new $class)->id('second')->labels(['Apr', 'May']);
        $second->dataset('Users', 'line', [5, 6]);
        $files = [tempnam(sys_get_temp_dir(), 'chart'), tempnam(sys_get_temp_dir(), 'chart')];
        file_put_contents($files[0], json_encode($first));
        file_put_contents($files[1], json_encode($second));

        $output = [];
        exec(
            'node '.escapeshellarg(__DIR__.'/../js/render-chart.js')." {$library} ".escapeshellarg($files[0]).' '.escapeshellarg($files[1]).' 2>&1',
            $output,
            $code
        );
        array_map('unlink', $files);

        expect($code)->toBe(0, implode("\n", $output));
    });
}
