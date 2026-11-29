<?php

declare(strict_types=1);

namespace Workbench\App\Support;

use ConsoleTVs\Charts\Classes\Apexcharts;
use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Classes\Billboard;
use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Frappe;
use ConsoleTVs\Charts\Classes\Fusioncharts;
use ConsoleTVs\Charts\Classes\Highcharts;
use ConsoleTVs\Charts\Classes\Lightweightcharts;

/**
 * Chart and asset catalogue of the end-to-end demo app.
 *
 * Every page of the workbench draws the same small line chart in whichever of
 * the eight libraries the URL names, with two interchangeable data sets so a
 * test can tell an update from the initial render. The library files come from
 * `tests/js/node_modules` (the exact versions the jsdom tests use), never a CDN.
 */
final class Demo
{
    /**
     * Library key (the `make:chart` name, lower case) to its chart class.
     *
     * @var array<string, class-string<BaseChart>>
     */
    public const array CLASSES = [
        'apexcharts' => Apexcharts\Chart::class,
        'billboard' => Billboard\Chart::class,
        'chartjs' => Chartjs\Chart::class,
        'echarts' => Echarts\Chart::class,
        'frappe' => Frappe\Chart::class,
        'fusioncharts' => Fusioncharts\Chart::class,
        'highcharts' => Highcharts\Chart::class,
        'lightweightcharts' => Lightweightcharts\Chart::class,
    ];

    /**
     * Files of `tests/js/node_modules` each library page loads, in order (served
     * by the `/vendor-js/` route). Stylesheets end in `.css`.
     *
     * @var array<string, list<string>>
     */
    public const array ASSETS = [
        'apexcharts' => ['apexcharts/dist/apexcharts.min.js'],
        'billboard' => ['billboard.js/dist/billboard.min.css', 'billboard.js/dist/billboard.pkgd.min.js'],
        'chartjs' => ['chart.js/dist/chart.umd.min.js'],
        'echarts' => ['echarts/dist/echarts.min.js'],
        'frappe' => ['frappe-charts/dist/frappe-charts.min.css', 'frappe-charts/dist/frappe-charts.umd.js'],
        'fusioncharts' => ['fusioncharts/fusioncharts.js', 'fusioncharts/fusioncharts.charts.js'],
        'highcharts' => ['highcharts/highcharts.js', 'highcharts/modules/accessibility.js'],
        'lightweightcharts' => ['lightweight-charts/dist/lightweight-charts.standalone.production.js'],
    ];

    /**
     * Builds the demo chart: one `line` dataset over dates (Lightweight Charts
     * needs real dates as labels). Unknown libraries abort with a 404.
     *
     * @param string $library Key of [self::CLASSES].
     * @param string $id Stable chart id (a JavaScript identifier).
     * @param int $set 1 gives three points, 2 gives four different ones.
     * @param string|null $apiUrl When given the chart loads its data from that URL (API mode) and has no datasets.
     */
    public static function chart(string $library, string $id, int $set = 1, ?string $apiUrl = null): BaseChart
    {
        $class = self::CLASSES[$library] ?? abort(404);
        $chart = (new $class)->id($id)->height(300);
        $chart->labels($set === 1 ? ['2025-01-01', '2025-01-02', '2025-01-03'] : ['2025-02-01', '2025-02-02', '2025-02-03', '2025-02-04']);
        $apiUrl === null
            ? $chart->dataset('Users', 'line', $set === 1 ? [1, 2, 3] : [4, 5, 6, 7])
            : $chart->load($apiUrl);

        return $chart;
    }
}
