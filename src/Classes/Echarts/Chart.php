<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Echarts;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Echarts\Chart as ChartFeatures;

/**
 * Chart rendered with Apache ECharts 6 (`echarts.init()` + `setOption()`).
 *
 * Supported major: ECharts 6. Include it before the script, for example
 * `<script src="https://cdn.jsdelivr.net/npm/echarts@6"></script>`. ECharts 6
 * ships a redesigned default theme; use `theme('v5')` with
 * `https://cdn.jsdelivr.net/npm/echarts@6/theme/v5.js` to keep the ECharts 5
 * look (see [\ConsoleTVs\Charts\Features\Echarts\Chart::theme()]).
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
    public string $dataset = Dataset::class;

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
    public string $theme = 'default';

    /**
     * Creates an ECharts chart wired to the `charts::echarts.container` and
     * `charts::echarts.script` views, with legend, tooltip and both axes
     * shown by default.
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

        $this->options([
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
     * Returns the options with the labels added as `xAxis.data`.
     *
     * The labels are merged into a copy of [$options]; the stored options are
     * not touched, so [formatOptions()] can be called any number of times with
     * the same result.
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb']);
     *     $chart->formatOptions(false, true);
     *     // ..."xAxis":{"show":true,"data":["Jan","Feb"]}...
     *     $chart->options['xAxis']; // ['show' => true], unchanged
     *
     * @return array<string, mixed> The options to encode.
     */
    #[\Override]
    protected function resolveOptions(): array
    {
        return array_replace_recursive($this->options, [
            'xAxis' => [
                'data' => $this->labels,
            ],
        ]);
    }
}
