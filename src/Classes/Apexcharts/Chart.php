<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Apexcharts;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Apexcharts\Chart as ChartFeatures;

/**
 * Chart rendered with ApexCharts 8 (`new ApexCharts(element, options).render()`).
 *
 * Supported major: ApexCharts 8. Include it before the script, for example
 * `<script src="https://cdn.jsdelivr.net/npm/apexcharts@8/dist/apexcharts.min.js"></script>`.
 *
 * LICENSE: ApexCharts is dual licensed and is not MIT. The free Community
 * license covers individuals, non-profits, educators and organizations whose
 * annual revenue, operating budget or funding is under USD 2 million; any
 * larger organization needs a paid commercial license from apexcharts.com, and
 * redistributing it inside a product needs the OEM license. This package
 * neither bundles nor licenses ApexCharts: check that you qualify before you
 * load it.
 *
 * Datasets become the `series` option. Every series keeps its own `type`
 * (`line`, `area`, `column`, ...), so one chart can mix them. The labels become
 * `xaxis.categories`, or the slice `labels` for the circular types `pie`,
 * `donut`, `radialBar` and `polarArea`, where only the first dataset is drawn
 * (added by [resolveOptions()] and the script). The chart type is [type()] when
 * you set it, else the type of the first dataset if it is circular, else
 * `line`. Series types `column` and `bar` both draw vertical bars in a mixed
 * chart; call `type('bar')` and `horizontal()` for horizontal bars. The fluent
 * helpers (`title()`, `stacked()`, `curve()`, ...) come from the
 * [\ConsoleTVs\Charts\Features\Apexcharts\Chart] trait.
 *
 * ApexCharts 8 turns the category axis of every non bar chart into a numeric
 * one and keeps the labels in the axis label formatter, so only bar charts
 * keep them in the resolved `xaxis.categories`.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Apexcharts\Chart;
 *     $chart->title('Sales')->curve('smooth');
 *     $chart->labels(['Jan', 'Feb', 'Mar']);
 *     $chart->dataset('Users', 'column', [10, 20, 30])->color('#3490DC');
 *     $chart->dataset('Trend', 'line', [12, 18, 28]);
 *
 * @see \ConsoleTVs\Charts\Features\Apexcharts\Chart
 * @see Dataset
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * ApexCharts chart types that draw slices from a plain list of numbers
     * and the labels, instead of named series on a category axis.
     *
     * Example:
     *
     *     in_array('donut', Chart::CIRCULAR_TYPES, true); // true
     */
    public const array CIRCULAR_TYPES = ['pie', 'donut', 'radialBar', 'polarArea'];

    /**
     * The dataset class [dataset()] instantiates, the ApexCharts [Dataset].
     * It is redeclared public here, so you can swap in your own subclass.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'column', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\Apexcharts\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public string $dataset = Dataset::class;

    /**
     * Creates an ApexCharts chart wired to the `charts::apexcharts.container`
     * and `charts::apexcharts.script` views. The chart fills its container, so
     * [height()] and [width()] size the element rather than the SVG.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Apexcharts\Chart;
     *     $chart->options['chart']['height']; // "100%"
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::apexcharts.container';
        $this->script = 'charts::apexcharts.script';

        $this->options([
            'chart' => [
                'height' => '100%',
                'width' => '100%',
            ],
        ]);
    }

    /**
     * Returns the options with the chart type and, when known, the labels.
     *
     * `chart.type` is added unless your options already set it: [$type] if
     * set, else the first dataset's type when it is circular, else `line`. For
     * a circular type the labels are added as `labels`, otherwise as
     * `xaxis.categories` (only when there are labels). Everything is merged
     * into a copy, the stored options are not touched, so [formatOptions()]
     * gives the same result every time.
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb'])->dataset('Users', 'column', [1, 2]);
     *     $chart->formatOptions(false, true);
     *     // ..."chart":{"height":"100%","width":"100%","type":"line"},"xaxis":{"categories":["Jan","Feb"]}...
     *
     * @return array<string, mixed> The options to encode.
     */
    #[\Override]
    protected function resolveOptions(): array
    {
        $type = $this->type;
        if ($type === '') {
            $first = $this->datasets[0]->type ?? '';
            $type = in_array($first, self::CIRCULAR_TYPES, true) ? $first : 'line';
        }

        $options = array_replace_recursive(['chart' => ['type' => $type]], $this->options);

        if (count($this->labels) === 0) {
            return $options;
        }

        $labels = in_array($options['chart']['type'], self::CIRCULAR_TYPES, true)
            ? ['labels' => $this->labels]
            : ['xaxis' => ['categories' => $this->labels]];

        return array_replace_recursive($options, $labels);
    }
}
