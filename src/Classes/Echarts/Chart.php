<?php

namespace ConsoleTVs\Charts\Classes\Echarts;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Echarts\Chart as ChartFeatures;

/**
 * Chart rendered with Apache ECharts (`echarts.init()` + `setOption()`).
 *
 * Datasets become the `series` option and the labels become `xAxis.data`
 * (added by [formatOptions()]). The fluent helpers (`title()`, `tooltip()`,
 * `theme()`, ...) come from the [\ConsoleTVs\Charts\Features\Echarts\Chart]
 * trait.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Echarts\Chart;
 *     $chart->theme('dark')->title('Sales');
 *     $chart->labels(['Jan', 'Feb', 'Mar']);
 *     $chart->dataset('Users', 'bar', [10, 20, 30])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Features\Echarts\Chart
 * @see Dataset
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * The dataset class [dataset()] instantiates, the ECharts [Dataset]. It is
     * redeclared public here, so you can swap in your own subclass.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'bar', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\Echarts\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public $dataset = Dataset::class;

    /**
     * Name of the ECharts theme passed as the second argument of
     * `echarts.init()`. The theme must be registered in the page's JavaScript
     * (or be built in, like `dark`); `default` selects no theme.
     *
     * Example:
     *
     *     $chart->theme('dark'); // sets this property, fluent
     *     $chart->theme; // "dark"
     *
     * @var string
     */
    public $theme = 'default';

    /**
     * Creates an ECharts chart wired to the `charts::echarts.container` and
     * `charts::echarts.script` views, with legend, tooltip and both axes
     * shown by default.
     *
     * The constructor returns the result of `options()`, which PHP ignores for
     * constructors; it is kept to avoid touching behavior.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Echarts\Chart;
     *     $chart->options['legend']; // ['show' => true]
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::echarts.container';
        $this->script = 'charts::echarts.script';

        return $this->options([
            'legend' => [
                'show' => true,
            ],
            'tooltip' => [
                'show' => true,
            ],
            'xAxis' => [
                'show' => true,
            ],
            'yAxis' => [
                'show' => true,
            ],
        ]);
    }

    /**
     * Formats the options after adding the labels as `xAxis.data`.
     *
     * The labels are merged into [$options] first, so this method has a side
     * effect: afterwards `$chart->options['xAxis']['data']` holds the labels.
     * The return value is the JSON string of [BaseChart::formatOptions()].
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb']);
     *     $chart->formatOptions(false, true);
     *     // ..."xAxis":{"show":true,"data":["Jan","Feb"]}...
     *
     * @param bool $strict   Print `[]` instead of an empty string when there are no options.
     * @param bool $noBraces Strip the outer braces so the result fits into an object literal.
     *
     * @return string
     */
    public function formatOptions(bool $strict = false, bool $noBraces = false)
    {
        $this->options([
            'xAxis' => [
                'data' => json_decode($this->formatLabels()),
            ],
        ]);

        return parent::formatOptions($strict, $noBraces);
    }
}
