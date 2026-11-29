<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Billboard;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Billboard\Chart as ChartFeatures;

/**
 * Chart rendered with Billboard.js 4 (`bb.generate()`), the maintained
 * successor of C3, which this package no longer supports.
 *
 * Supported major: Billboard.js 4. Include its stylesheet and the bundle that
 * contains D3 before the script, for example
 * `<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/billboard.js@4/dist/billboard.min.css">` and
 * `<script src="https://cdn.jsdelivr.net/npm/billboard.js@4/dist/billboard.pkgd.min.js"></script>`.
 * Billboard.js is MIT licensed.
 *
 * Datasets become `data.columns` and `data.types` (the script converts them
 * with `<id>_data()`), and the labels become `axis.x.categories` on a
 * category axis (added by [resolveOptions()]). Options are the
 * `bb.generate()` options; do not set `data` or `bindto` through them because
 * the script owns both. The fluent helpers (`title()`, `displayLegend()`,
 * `donut()`, ...) come from the [\ConsoleTVs\Charts\Features\Billboard\Chart]
 * trait.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Billboard\Chart;
 *     $chart->title('Sales')->label('Revenue');
 *     $chart->labels(['Jan', 'Feb', 'Mar']);
 *     $chart->dataset('Users', 'bar', [10, 20, 30])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Features\Billboard\Chart
 * @see Dataset
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * The dataset class [dataset()] instantiates, the Billboard.js [Dataset].
     * It is redeclared public here, so you can swap in your own subclass.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'bar', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\Billboard\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public string $dataset = Dataset::class;

    /**
     * Creates a Billboard.js chart wired to the `charts::billboard.container`
     * and `charts::billboard.script` views, with the x axis set to the
     * `category` type so the labels are used as tick texts.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Billboard\Chart;
     *     $chart->options['axis']['x']['type']; // "category"
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::billboard.container';
        $this->script = 'charts::billboard.script';

        $this->options([
            'axis' => [
                'x' => [
                    'type' => 'category',
                ],
            ],
        ]);
    }

    /**
     * Returns the options with the labels added as `axis.x.categories`.
     *
     * Only when there are labels, they are merged into a copy of [$options];
     * the stored options are not touched, so [formatOptions()] can be called
     * any number of times with the same result.
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb']);
     *     $chart->formatOptions(false, true);
     *     // ..."axis":{"x":{"type":"category","categories":["Jan","Feb"]}}...
     *     isset($chart->options['axis']['x']['categories']); // false, unchanged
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
            'axis' => [
                'x' => [
                    'categories' => $this->labels,
                ],
            ],
        ]);
    }
}
