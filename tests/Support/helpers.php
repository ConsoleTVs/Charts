<?php

use ConsoleTVs\Charts\Classes\BaseChart;

/**
 * Fixed chart id used by every rendering test so snapshots are stable.
 */
const TEST_CHART_ID = 'testchartidabcdefghijklm';

/**
 * Chart libraries supported by the package, keyed by their namespace segment.
 *
 * @return array<string, array{0: class-string<BaseChart>, 1: string}> Chart class and view prefix.
 */
function chartLibraries(): array
{
    return [
        'C3' => [ConsoleTVs\Charts\Classes\C3\Chart::class, 'c3'],
        'Chartjs' => [ConsoleTVs\Charts\Classes\Chartjs\Chart::class, 'chartjs'],
        'Echarts' => [ConsoleTVs\Charts\Classes\Echarts\Chart::class, 'echarts'],
        'Frappe' => [ConsoleTVs\Charts\Classes\Frappe\Chart::class, 'frappe'],
        'Fusioncharts' => [ConsoleTVs\Charts\Classes\Fusioncharts\Chart::class, 'fusioncharts'],
        'Highcharts' => [ConsoleTVs\Charts\Classes\Highcharts\Chart::class, 'highcharts'],
    ];
}

/**
 * Builds a chart of the given library with a deterministic id, three labels
 * and two datasets (a line and a bar one).
 *
 * @param class-string<BaseChart> $class
 */
function makeChart(string $class): BaseChart
{
    $chart = new $class;
    $chart->id = TEST_CHART_ID;
    $chart->labels(['Jan', 'Feb', 'Mar']);
    $chart->dataset('Users', 'line', [1, 2, 3]);
    $chart->dataset('Orders', 'bar', [3, 2]);

    return $chart;
}

/**
 * Pretty-prints a value as JSON for use in snapshots.
 */
function pretty(mixed $value): string
{
    return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
}

/**
 * Calls every fluent feature method listed in $calls on a fresh object each
 * time and collects the resulting options.
 *
 * @param callable                           $make  Returns a fresh chart or dataset.
 * @param array<string, array<int, mixed>>   $calls Method name (optionally suffixed by "#label") => arguments.
 *
 * @return array<string, array> Label => resulting `options` property.
 */
function featureOptions(callable $make, array $calls): array
{
    $result = [];
    foreach ($calls as $label => $args) {
        $object = $make();
        $method = explode('#', $label)[0];
        $returned = $object->$method(...$args);
        expect($returned)->toBe($object, "{$label} must be fluent");
        $result[$label] = $object->options;
    }

    return $result;
}
