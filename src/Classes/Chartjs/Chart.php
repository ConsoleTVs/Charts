<?php

namespace ConsoleTVs\Charts\Classes\Chartjs;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Chartjs\Chart as ChartFeatures;

/**
 * Chart rendered with Chart.js (the v2 option layout, e.g. `xAxes`/`yAxes`).
 *
 * The constructor seeds two defaults: a free aspect ratio and a y axis that
 * starts at zero. The script view builds `new Chart(ctx, {type, data,
 * options, plugins})`; the type falls back to the first dataset's type. The
 * fluent helpers (`title()`, `displayLegend()`, `displayAxes()`, ...) come
 * from the [\ConsoleTVs\Charts\Features\Chartjs\Chart] trait.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Chartjs\Chart;
 *     $chart->title('Sales')->displayLegend(false);
 *     $chart->labels(['Jan', 'Feb', 'Mar']);
 *     $chart->dataset('Users', 'line', [10, 20, 30])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Features\Chartjs\Chart
 * @see Dataset
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * The dataset class [dataset()] instantiates, the Chart.js [Dataset]. It is
     * redeclared public here, so you can swap in your own subclass.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'line', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\Chartjs\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public $dataset = Dataset::class;

    /**
     * Creates a Chart.js chart wired to the `charts::chartjs.container` and
     * `charts::chartjs.script` views, with `maintainAspectRatio: false` and a
     * y axis that begins at zero as default options.
     *
     * The constructor returns the result of `options()`, which PHP ignores for
     * constructors; it is kept to avoid touching behavior.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Chartjs\Chart;
     *     $chart->options['maintainAspectRatio']; // false
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::chartjs.container';
        $this->script = 'charts::chartjs.script';

        return $this->options([
            'maintainAspectRatio' => false,
            'scales'              => [
                'xAxes' => [],
                'yAxes' => [
                    [
                        'ticks' => [
                            'beginAtZero' => true,
                        ],
                    ],
                ],
            ],
        ]);
    }
}
