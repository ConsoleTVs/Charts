<?php

namespace ConsoleTVs\Charts\Classes\Highcharts;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Highcharts\Chart as ChartFeatures;

/**
 * Chart rendered with Highcharts (`new Highcharts.Chart(id, options)`).
 *
 * Datasets become the `series` option and the labels become
 * `xAxis.categories` (added by [formatOptions()]). The fluent helpers
 * (`title()`, `label()`, `doughnut()`, ...) come from the
 * [\ConsoleTVs\Charts\Features\Highcharts\Chart] trait.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Highcharts\Chart;
 *     $chart->title('Sales')->label('Revenue');
 *     $chart->labels(['Jan', 'Feb', 'Mar']);
 *     $chart->dataset('Users', 'column', [10, 20, 30])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Features\Highcharts\Chart
 * @see Dataset
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * The dataset class [dataset()] instantiates, the Highcharts [Dataset]. It is
     * redeclared public here, so you can swap in your own subclass.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'column', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\Highcharts\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public $dataset = Dataset::class;

    /**
     * Creates a Highcharts chart wired to the `charts::highcharts.container`
     * and `charts::highcharts.script` views, with the Highcharts credits
     * link and the default title turned off.
     *
     * The constructor returns the result of `options()`, which PHP ignores for
     * constructors; it is kept to avoid touching behavior.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Highcharts\Chart;
     *     $chart->options['credits']; // ['enabled' => false]
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::highcharts.container';
        $this->script = 'charts::highcharts.script';

        return $this->options([
            'credits' => [
                'enabled' => false,
            ],
            'title' => [
                'text' => null,
            ],
        ]);
    }

    /**
     * Formats the options after adding the labels as `xAxis.categories`.
     *
     * Only when there are labels, they are merged into [$options] first, so
     * this method has a side effect on that property. The return value is the
     * JSON string of [BaseChart::formatOptions()].
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb']);
     *     $chart->formatOptions(false, true);
     *     // ..."xAxis":{"categories":["Jan","Feb"]}...
     *
     * @param bool $strict   Print `[]` instead of an empty string when there are no options.
     * @param bool $noBraces Strip the outer braces so the result fits into an object literal.
     *
     * @return string
     */
    public function formatOptions(bool $strict = false, bool $noBraces = false)
    {
        if (count($this->labels) > 0) {
            $this->options([
                'xAxis' => [
                    'categories' => json_decode($this->formatLabels()),
                ],
            ]);
        }

        return parent::formatOptions($strict, $noBraces);
    }
}
