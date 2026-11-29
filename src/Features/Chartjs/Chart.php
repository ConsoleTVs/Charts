<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Chartjs;

/**
 * Fluent Chart.js helpers for [\ConsoleTVs\Charts\Classes\Chartjs\Chart].
 *
 * Each method writes Chart.js (v2 layout: `legend`, `scales.xAxes`, `title`)
 * options through `options()` and returns the chart. The trait relies on the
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
     * `legend.display`).
     *
     * Example:
     *
     *     $chart->displayLegend(false); // options: ['legend' => ['display' => false]]
     *
     * @param bool $legend True to show the legend.
     *
     * @return static
     */
    public function displayLegend(bool $legend): static
    {
        return $this->options([
            'legend' => [
                'display' => $legend,
            ],
        ]);
    }

    /**
     * Sets the legend position (Chart.js v2 `legend.position`).
     *
     * The value is not validated; Chart.js ignores unknown positions.
     *
     * Example:
     *
     *     $chart->legendPosition('bottom'); // options: ['legend' => ['position' => 'bottom']]
     *
     * @param string $position One of `top`, `left`, `bottom` or `right`.
     *
     * @return static
     */
    public function legendPosition(string $position): static
    {
        $this->options([
            'legend' => [
                'position' => $position,
            ],
        ]);

        return $this;
    }

    /**
     * Shows or hides the axes.
     *
     * By default it targets the cartesian scales (`scales.xAxes[0]` and
     * `scales.yAxes[0]`). With `$strict` it targets the radial `scale` option
     * used by radar and polar area charts instead.
     *
     * Example:
     *
     *     $chart->displayAxes(false);       // cartesian charts
     *     $chart->displayAxes(false, true); // radar / polarArea charts
     *
     * @param bool $axes   True to show the axes.
     * @param bool $strict Use the radial `scale` option instead of `scales`.
     *
     * @return static
     */
    public function displayAxes(bool $axes, bool $strict = false): static
    {
        if ($strict) {
            return $this->options([
                'scale' => [
                    'display' => $axes,
                ],
            ]);
        }

        return $this->options([
            'scales' => [
                'xAxes' => [
                    [
                        'display' => $axes,
                    ],
                ],
                'yAxes' => [
                    [
                        'display' => $axes,
                    ],
                ],
            ],
        ]);
    }

    /**
     * Sets the width of the bars as a fraction of the available space
     * (Chart.js `barPercentage` on the first x axis).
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
            'scales' => [
                'xAxes' => [
                    [
                        'barPercentage' => $width,
                    ],
                ],
            ],
        ]);
    }

    /**
     * Sets the chart title (Chart.js `title`) and makes it visible.
     *
     * Example:
     *
     *     $chart->title('Sales');
     *     $chart->title('Sales', 18, '#333', 'normal', 'Arial, sans-serif');
     *
     * @param string $title       The title text.
     * @param int    $font_size   Font size in pixels.
     * @param string $color       CSS font color.
     * @param string $font_weight CSS font style, e.g. `bold` or `normal`.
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
            'title' => [
                'display'    => true,
                'fontFamily' => $font_family,
                'fontSize'   => $font_size,
                'fontColor'  => $color,
                'fontStyle'  => $font_weight,
                'text'       => $title,
            ],
        ]);
    }
}
