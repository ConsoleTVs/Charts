<?php

namespace ConsoleTVs\Charts\Features\C3;

/**
 * Fluent C3 helpers for [\ConsoleTVs\Charts\Classes\C3\Chart].
 *
 * Each method writes one C3 option through `options()` and returns the
 * chart. The trait relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\BaseChart]).
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\C3\Chart;
 *     $chart->legend(false)->grid(true)->tooltip(false);
 *
 * C3 support is dropped in 8.0.0.
 *
 * @see \ConsoleTVs\Charts\Classes\C3\Chart
 *
 * @deprecated Deprecated since 6.11.0, removed in 8.0.0 (C3 is effectively unmaintained upstream). Use another library.
 */
trait Chart
{
    /**
     * Shows or hides the chart legend, the list of series names (C3
     * `legend.show`).
     *
     * Example:
     *
     *     $chart->legend(false); // options: ['legend' => ['show' => false]]
     *
     * @param bool $display True to show the legend.
     *
     * @return static
     */
    public function legend(bool $display)
    {
        return $this->options([
            'legend' => [
                'show' => $display,
            ],
        ]);
    }

    /**
     * Shows or hides the grid lines on both axes (C3 `grid.x.show` and
     * `grid.y.show`).
     *
     * Example:
     *
     *     $chart->grid(true); // options: ['grid' => ['x' => ['show' => true], 'y' => ['show' => true]]]
     *
     * @param bool $display True to show the grid.
     *
     * @return static
     */
    public function grid(bool $display)
    {
        return $this->options([
            'grid' => [
                'x' => [
                    'show' => $display,
                ],
                'y' => [
                    'show' => $display,
                ],
            ],
        ]);
    }

    /**
     * Shows or hides the tooltip that appears on hover (C3 `tooltip.show`).
     *
     * Example:
     *
     *     $chart->tooltip(false); // options: ['tooltip' => ['show' => false]]
     *
     * @param bool $display True to show the tooltip.
     *
     * @return static
     */
    public function tooltip(bool $display)
    {
        return $this->options([
            'tooltip' => [
                'show' => $display,
            ],
        ]);
    }
}
