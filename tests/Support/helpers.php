<?php

use ConsoleTVs\Charts\Classes\BaseChart;

/**
 * Fixed chart id used by every rendering test so snapshots are stable.
 *
 * Real charts get a random id from the constructor, which would change the
 * rendered output on every run. It has 25 lowercase letters like a real id.
 */
const TEST_CHART_ID = 'testchartidabcdefghijklm';

/**
 * Lists the chart libraries supported by the package, for data driven tests
 * that must run once per library.
 *
 * The key is the namespace segment (`Chartjs`) and also the folder name under
 * `src/Classes`; the value pairs the Chart class with the view prefix
 * (`charts::chartjs.script`). Add an entry here when a library is added.
 *
 * Example:
 *
 *     foreach (chartLibraries() as $name => [$class, $view]) {
 *         $chart = makeChart($class);
 *     }
 *
 * @return array<string, array{0: class-string<BaseChart>, 1: string}> Chart class and view prefix.
 */
function chartLibraries(): array
{
    return [
        'Apexcharts' => [ConsoleTVs\Charts\Classes\Apexcharts\Chart::class, 'apexcharts'],
        'Billboard' => [ConsoleTVs\Charts\Classes\Billboard\Chart::class, 'billboard'],
        'Chartjs' => [ConsoleTVs\Charts\Classes\Chartjs\Chart::class, 'chartjs'],
        'Echarts' => [ConsoleTVs\Charts\Classes\Echarts\Chart::class, 'echarts'],
        'Frappe' => [ConsoleTVs\Charts\Classes\Frappe\Chart::class, 'frappe'],
        'Fusioncharts' => [ConsoleTVs\Charts\Classes\Fusioncharts\Chart::class, 'fusioncharts'],
        'Highcharts' => [ConsoleTVs\Charts\Classes\Highcharts\Chart::class, 'highcharts'],
        'Lightweightcharts' => [ConsoleTVs\Charts\Classes\Lightweightcharts\Chart::class, 'lightweightcharts'],
    ];
}

/**
 * Builds a chart of the given library with a deterministic id, three labels
 * and two datasets (a line and a bar one).
 *
 * The second dataset is deliberately shorter than the labels, so snapshots
 * also cover the zero padding of `matchValues()`.
 *
 * Example:
 *
 *     $chart = makeChart(ConsoleTVs\Charts\Classes\Chartjs\Chart::class);
 *     $chart->id; // TEST_CHART_ID
 *
 * @param class-string<BaseChart> $class The library chart class to instantiate.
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
 *
 * Slashes and unicode are left unescaped so snapshots stay readable, and a
 * trailing newline is added so the files end like text files do.
 *
 * Example:
 *
 *     assertMatchesSnapshot(pretty($chart->options), 'features/chartjs');
 *
 * @param mixed $value Anything `json_encode()` accepts.
 */
function pretty(mixed $value): string
{
    return json_encode($value, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n";
}

/**
 * Calls every fluent feature method listed in $calls on a fresh object each
 * time and collects the resulting options.
 *
 * Besides collecting, it asserts that each call returned the object itself,
 * which is the fluent contract of every feature helper.
 *
 * Example:
 *
 *     featureOptions(fn () => new Chartjs\Chart, [
 *         'title' => ['Sales'],
 *         'displayAxes#hidden' => [false],   // "#hidden" only labels the case
 *     ]);
 *
 * @param callable                         $make  Returns a fresh chart or dataset.
 * @param array<string, array<int, mixed>> $calls Method name (optionally suffixed by "#label") => arguments.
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
