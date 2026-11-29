<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Highcharts;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Highcharts\Chart as ChartFeatures;

/**
 * Chart rendered with Highcharts 13 (`new Highcharts.Chart(id, options)`).
 *
 * Supported major: Highcharts 13. Include it before the script, for example
 * `<script src="https://code.highcharts.com/13/highcharts.js"></script>`.
 * Highcharts is commercial software: it is free for non-commercial use only,
 * and every other use needs your own license from highcharts.com. This package
 * neither bundles nor licenses it.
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
    public string $dataset = Dataset::class;

    /**
     * Creates a Highcharts chart wired to the `charts::highcharts.container`
     * and `charts::highcharts.script` views, with the Highcharts credits
     * link and the default title turned off.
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

        $this->options([
            'credits' => [
                'enabled' => false,
            ],
            'title' => [
                'text' => null,
            ],
        ]);
    }

    /**
     * Returns the options with the labels added as `xAxis.categories`.
     *
     * Only when there are labels, they are merged into a copy of [$options];
     * the stored options are not touched, so [formatOptions()] can be called
     * any number of times with the same result.
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb']);
     *     $chart->formatOptions(false, true);
     *     // ..."xAxis":{"categories":["Jan","Feb"]}...
     *     isset($chart->options['xAxis']); // false, unchanged
     *
     * @return array<string, mixed> The options to encode.
     */
    #[\Override]
    protected function resolveOptions(): array
    {
        if (count($this->labels) === 0) {
            return $this->options;
        }

        return array_replace_recursive($this->options, [
            'xAxis' => [
                'categories' => $this->labels,
            ],
        ]);
    }
}
