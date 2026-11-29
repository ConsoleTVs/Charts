<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Frappe;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\Frappe\Chart as ChartFeatures;

/**
 * Chart rendered with Frappe Charts 2 (`new window['frappe-charts'].Chart(selector, config)`).
 *
 * Supported major: Frappe Charts 2. Include its stylesheet and script before
 * the script view: `https://cdn.jsdelivr.net/npm/frappe-charts@2/dist/frappe-charts.min.css`
 * and `https://cdn.jsdelivr.net/npm/frappe-charts@2/dist/frappe-charts.umd.js`.
 * The 2.x browser build exposes `window['frappe-charts']`; the `window.frappe`
 * global of Frappe Charts 1 no longer exists.
 *
 * Frappe takes series colors from one chart level `colors` list, which
 * [formatOptions()] builds from the datasets' `color` options and
 * [$default_colors]. The chart type passed to Frappe is `pie` or
 * `percentage` when one dataset has that type (see [$special_datasets]),
 * otherwise `axis-mixed`. The fluent helpers (`title()`, `stacked()`, ...) come
 * from the [\ConsoleTVs\Charts\Features\Frappe\Chart] trait.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Frappe\Chart;
 *     $chart->title('Sales')->spaceRatio(0.5);
 *     $chart->labels(['Jan', 'Feb', 'Mar']);
 *     $chart->dataset('Users', 'bar', [10, 20, 30])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Features\Frappe\Chart
 * @see Dataset
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * The dataset class [dataset()] instantiates, the Frappe [Dataset]. It is
     * redeclared public here, so you can swap in your own subclass.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'bar', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\Frappe\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public string $dataset = Dataset::class;

    /**
     * Palette used, in order, for datasets without their own `color`.
     * It wraps around after the last entry.
     *
     * Example:
     *
     *     $chart->default_colors = ['#111111', '#222222'];
     *
     * @var array<int, string>
     */
    public array $default_colors = [
        '#E3342F', '#F6993F', '#FFED4A', '#38C172', '#4DC0B5', '#3490DC', '#6574CD', '#9561E2', '#F66D9B',
    ];

    /**
     * Dataset types that change the whole chart type instead of being mixed
     * into an axis chart. The script view uses the first of these found among
     * the datasets as the Frappe `type`.
     *
     * Example:
     *
     *     $chart->dataset('Share', 'percentage', [40, 60]); // renders as a percentage chart
     *
     * @var array<int, string>
     */
    public array $special_datasets = [
        'pie', 'percentage',
    ];

    /**
     * Creates a Frappe chart wired to the `charts::frappe.container` and
     * `charts::frappe.script` views, with a bar `spaceRatio` of 0.75 as the
     * only default option.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Frappe\Chart;
     *     $chart->options['barOptions']['spaceRatio']; // 0.75
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::frappe.container';
        $this->script = 'charts::frappe.script';

        $this->options([
            'barOptions' => [
                'spaceRatio' => 0.75,
            ],
        ]);
    }

    /**
     * Returns the options with the `colors` option built from the datasets.
     *
     * A dataset with its own `color` option uses it; every other dataset takes
     * the next entry of `$default_colors`, wrapping around after the last one.
     * The dataset options are only read, so calling this method repeatedly
     * always produces the same result: the computed list is merged into a copy
     * of [$options], which stays untouched.
     *
     * Example:
     *
     *     $chart->dataset('A', 'bar', [1])->color('#000000');
     *     $chart->dataset('B', 'bar', [2]);
     *     $chart->formatOptions(false, true);
     *     // ..."colors":["#000000","#E3342F"]...
     *
     * @return array<string, mixed> The options to encode.
     */
    #[\Override]
    protected function resolveOptions(): array
    {
        $colors = [];
        $default = 0;
        foreach ($this->datasets as $dataset) {
            if (array_key_exists('color', $dataset->options)) {
                $colors[] = $dataset->options['color'];

                continue;
            }

            $colors[] = $this->default_colors[$default++ % count($this->default_colors)];
        }

        return array_replace_recursive($this->options, [
            'colors' => $colors,
        ]);
    }
}
