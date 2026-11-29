<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Chartjs;

/**
 * Fluent Chart.js helpers for [\ConsoleTVs\Charts\Classes\Chartjs\Chart].
 *
 * Each method writes Chart.js 4 options (`plugins.legend`, `plugins.title`,
 * `scales.x` and `scales.y`) through `options()` and returns the chart. The trait relies on the
 * host class providing `options()` ([\ConsoleTVs\Charts\Classes\BaseChart]).
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Chartjs\Chart;
 *     $chart->title('Sales')->legendPosition('bottom')->displayAxes(true);
 *
 * @see \ConsoleTVs\Charts\Classes\Chartjs\Chart
 */
trait Chart
{
    /**
     * Hides or restores the legend and the axes at once, for sparkline like
     * charts.
     *
     * Note the inverted meaning of the argument, the same in every library:
     * `true` (the default) hides them, `false` shows them. It calls
     * [displayLegend()] and [displayAxes()] with the opposite value.
     *
     * Example:
     *
     *     $chart->minimalist();      // no legend, no axes
     *     $chart->minimalist(false); // legend and axes visible again
     *
     * @param bool $display True to hide the legend and axes, false to show them.
     *
     * @return static
     */
    public function minimalist(bool $display = true): static
    {
        $this->displayLegend(!$display);

        return $this->displayAxes(!$display);
    }

    /**
     * Shows or hides the legend, the list of dataset labels (Chart.js
     * `plugins.legend.display`).
     *
     * Example:
     *
     *     $chart->displayLegend(false); // options: ['plugins' => ['legend' => ['display' => false]]]
     *
     * @param bool $legend True to show the legend.
     *
     * @return static
     */
    public function displayLegend(bool $legend): static
    {
        return $this->options([
            'plugins' => [
                'legend' => [
                    'display' => $legend,
                ],
            ],
        ]);
    }

    /**
     * Sets the legend position (Chart.js `plugins.legend.position`).
     *
     * The value is not validated; Chart.js ignores unknown positions.
     *
     * Example:
     *
     *     $chart->legendPosition('bottom'); // options: ['plugins' => ['legend' => ['position' => 'bottom']]]
     *
     * @param string $position One of `top`, `left`, `bottom`, `right`, `center` or `chartArea`.
     *
     * @return static
     */
    public function legendPosition(string $position): static
    {
        return $this->options([
            'plugins' => [
                'legend' => [
                    'position' => $position,
                ],
            ],
        ]);
    }

    /**
     * Shows or hides the axes.
     *
     * By default it targets the cartesian scales (`scales.x` and `scales.y`).
     * With `$strict` it targets the radial scale (`scales.r`) used by radar and
     * polar area charts instead.
     *
     * Example:
     *
     *     $chart->displayAxes(false);       // cartesian charts
     *     $chart->displayAxes(false, true); // radar / polarArea charts
     *
     * @param bool $axes   True to show the axes.
     * @param bool $strict Target the radial `scales.r` scale instead of `scales.x` and `scales.y`.
     *
     * @return static
     */
    public function displayAxes(bool $axes, bool $strict = false): static
    {
        if ($strict) {
            return $this->options([
                'scales' => [
                    'r' => [
                        'display' => $axes,
                    ],
                ],
            ]);
        }

        return $this->options([
            'scales' => [
                'x' => [
                    'display' => $axes,
                ],
                'y' => [
                    'display' => $axes,
                ],
            ],
        ]);
    }

    /**
     * Sets the width of the bars as a fraction of the available space.
     *
     * Chart.js 3 moved `barPercentage` from the scale to the dataset, so this
     * writes it to `options.datasets.bar`, the defaults of every bar dataset.
     * A `barPercentage` set on one dataset still wins over it.
     *
     * Example:
     *
     *     $chart->barWidth(0.5); // bars use half of their category width
     *
     * @param float $width A value between 0 and 1.
     *
     * @return static
     */
    public function barWidth(float $width): static
    {
        return $this->options([
            'datasets' => [
                'bar' => [
                    'barPercentage' => $width,
                ],
            ],
        ]);
    }

    /**
     * Draws bar charts horizontally by making the y axis the index axis
     * (Chart.js `indexAxis: 'y'`).
     *
     * This replaces the `horizontalBar` chart type, which Chart.js 3 removed:
     * use the `bar` type together with this method. `false` restores vertical
     * bars.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'bar', [1, 2, 3]);
     *     $chart->horizontal(); // options: ['indexAxis' => 'y']
     *
     * @param bool $horizontal True for horizontal bars.
     *
     * @return static
     */
    public function horizontal(bool $horizontal = true): static
    {
        return $this->options([
            'indexAxis' => $horizontal ? 'y' : 'x',
        ]);
    }

    /**
     * Sets the chart title (Chart.js `plugins.title`) and makes it visible.
     *
     * Chart.js 3 replaced `fontFamily`, `fontSize`, `fontColor` and `fontStyle`
     * with `color` and a `font` object (`family`, `size`, `weight`).
     *
     * Example:
     *
     *     $chart->title('Sales');
     *     $chart->title('Sales', 18, '#333', 'normal', 'Arial, sans-serif');
     *
     * @param string $title       The title text.
     * @param int    $font_size   Font size in pixels.
     * @param string $color       CSS font color.
     * @param string $font_weight CSS font weight, e.g. `bold` or `normal`.
     * @param string $font_family CSS font family list.
     *
     * @return static
     */
    public function title(
        string $title,
        int $font_size = 14,
        string $color = '#666',
        string $font_weight = 'bold',
        string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif"
    ): static {
        return $this->options([
            'plugins' => [
                'title' => [
                    'display' => true,
                    'text'    => $title,
                    'color'   => $color,
                    'font'    => [
                        'family' => $font_family,
                        'size'   => $font_size,
                        'weight' => $font_weight,
                    ],
                ],
            ],
        ]);
    }
}
