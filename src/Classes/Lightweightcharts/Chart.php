<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Lightweightcharts;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Lightweightcharts\Chart as ChartFeatures;

/**
 * Time series and financial chart rendered with TradingView Lightweight Charts
 * 5 (`LightweightCharts.createChart()` + `chart.addSeries()`).
 *
 * Supported major: Lightweight Charts 5. Include the standalone build before
 * the script, for example
 * `<script src="https://cdn.jsdelivr.net/npm/lightweight-charts@5/dist/lightweight-charts.standalone.production.js"></script>`.
 * The library is Apache-2.0 licensed.
 *
 * ATTRIBUTION IS MANDATORY. The Lightweight Charts license requires you to
 * credit TradingView and to link to https://www.tradingview.com on the page
 * that shows the chart. The library's TradingView logo in the corner of the
 * chart (`layout.attributionLogo`) satisfies this, so this class keeps it ON
 * by default and offers no helper to turn it off. Only switch it off with
 * `options(['layout' => ['attributionLogo' => false]])` when the page already
 * carries the notice and the link required by the license, and keep it on
 * otherwise.
 *
 * The labels are the time axis: each label becomes the `time` of the point at
 * the same position, so use values Lightweight Charts understands, either
 * `YYYY-MM-DD` strings or UTC timestamps in seconds, in strictly ascending
 * order. A dataset type is a series type: `line`, `area`, `bar`,
 * `candlestick`, `histogram` or `baseline`. Datasets are not stored in the
 * options: the script adds one series per dataset and fills it with
 * `setData()`. Options are Lightweight Charts chart options (`layout`,
 * `grid`, `timeScale`, ...); `autoSize` is on so the chart fills its
 * container. The fluent helpers (`displayGrid()`, `timeVisible()`, ...) come
 * from the [\ConsoleTVs\Charts\Features\Lightweightcharts\Chart] trait.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Lightweightcharts\Chart;
 *     $chart->displayGrid(false);
 *     $chart->labels(['2025-01-02', '2025-01-03', '2025-01-06']);
 *     $chart->dataset('Close', 'line', [101.5, 103.2, 102.8])->color('#3490DC');
 *     $chart->dataset('Price', 'candlestick', [[100, 104, 99, 101.5], [101.5, 105, 101, 103.2], [103.2, 104, 102, 102.8]]);
 *
 * @see \ConsoleTVs\Charts\Features\Lightweightcharts\Chart
 * @see Dataset
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * The dataset class [dataset()] instantiates, the Lightweight Charts
     * [Dataset]. It is redeclared public here, so you can swap in your own
     * subclass.
     *
     * Example:
     *
     *     $chart->dataset('Close', 'line', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\Lightweightcharts\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public string $dataset = Dataset::class;

    /**
     * Creates a Lightweight Charts chart wired to the
     * `charts::lightweightcharts.container` and
     * `charts::lightweightcharts.script` views. The chart resizes with its
     * container (`autoSize`) and keeps the TradingView attribution logo
     * (`layout.attributionLogo`) that the library's license requires.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Lightweightcharts\Chart;
     *     $chart->options['layout']['attributionLogo']; // true
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::lightweightcharts.container';
        $this->script = 'charts::lightweightcharts.script';

        $this->options([
            'autoSize' => true,
            'layout' => [
                'attributionLogo' => true,
            ],
        ]);
    }
}
