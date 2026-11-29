<?php

namespace ConsoleTVs\Charts\Classes\Fusioncharts;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Fusioncharts\Chart as ChartFeatures;
use Illuminate\Support\Collection;

/**
 * Chart rendered with FusionCharts (`new FusionCharts({...}).render()`).
 *
 * The script view passes the options as the `dataSource.chart` object, the
 * labels as `categories` and the datasets as `dataset`. The FusionCharts type
 * is the dataset type when it is one of [$keepType], otherwise [$comboType]
 * (`mscombi2d`), where each dataset picks its own `renderAs`. The fluent
 * helpers (`title()`, `subtitle()`, `export()`, ...) come from the
 * [\ConsoleTVs\Charts\Features\Fusioncharts\Chart] trait.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Fusioncharts\Chart;
 *     $chart->title('Sales')->subtitle('2024');
 *     $chart->labels(['Jan', 'Feb', 'Mar']);
 *     $chart->dataset('Users', 'column2d', [10, 20, 30])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Features\Fusioncharts\Chart
 * @see Dataset
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * The dataset class [dataset()] instantiates, the FusionCharts [Dataset]. It is
     * redeclared public here, so you can swap in your own subclass.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'column2d', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\Fusioncharts\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public $dataset = Dataset::class;

    /**
     * Chart types that are used as the FusionCharts chart type as they are.
     * Every other type is replaced by [$comboType], and the dataset type is
     * then used as its `renderAs`.
     *
     * Example:
     *
     *     $chart->keepType[] = 'pie3d'; // render 'pie3d' as a real pie chart
     *
     * @var array<int, string>
     */
    public $keepType = ['pie2d', 'doughnut2d'];

    /**
     * The FusionCharts multi series chart type used when the chart type is
     * not in [$keepType]. `mscombi2d` lets every dataset set its own
     * `renderAs` (column, line, area).
     *
     * Example:
     *
     *     $chart->comboType = 'mscombidy2d'; // a combination chart with a secondary axis
     *
     * @var string
     */
    public $comboType = 'mscombi2d';

    /**
     * Creates a FusionCharts chart wired to the `charts::fusioncharts.container`
     * and `charts::fusioncharts.script` views, with a plain white, borderless,
     * flat look as default options.
     *
     * The constructor returns the result of `options()`, which PHP ignores for
     * constructors; it is kept to avoid touching behavior.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Fusioncharts\Chart;
     *     $chart->options['bgColor']; // "#ffffff"
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::fusioncharts.container';
        $this->script = 'charts::fusioncharts.script';

        return $this->options([
            'bgColor'                 => '#ffffff',
            'borderAlpha'             => 0,
            'canvasBorderAlpha'       => 0,
            'usePlotGradientColor'    => false,
            'plotBorderAlpha'         => 0,
            'divlineColor'            => '#22292F',
            'divLineIsDashed'         => true,
            'showAlternateHGridColor' => false,
            'captionFontBold'         => true,
            'captionFontSize'         => 14,
            'subcaptionFontBold'      => false,
            'subcaptionFontSize'      => 14,
            'legendBorderAlpha'       => 0,
            'legendShadow'            => 0,
            'hoverfillcolor'          => '#CCCCCC',
            'piebordercolor'          => '#FFFFFF',
            'use3DLighting'           => false,
            'showShadow'              => false,
        ]);
    }

    /**
     * Formats the labels as FusionCharts categories: `[{"label": "Jan"}, ...]`.
     *
     * Unlike [BaseChart::formatLabels()] this uses `Collection::toJson()`
     * with default flags, so it does not apply the script safe escaping.
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb']);
     *     $chart->formatLabels(); // [{"label":"Jan"},{"label":"Feb"}]
     *
     * @return string
     */
    public function formatLabels()
    {
        return Collection::make($this->labels)
            ->map(function ($label) {
                return ['label' => $label];
            })
            ->toJson();
    }
}
