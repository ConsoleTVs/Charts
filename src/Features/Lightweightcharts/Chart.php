<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Lightweightcharts;

/**
 * Fluent Lightweight Charts helpers for
 * [\ConsoleTVs\Charts\Classes\Lightweightcharts\Chart].
 *
 * Each method writes Lightweight Charts chart options (`grid`, `layout`,
 * `timeScale`, `rightPriceScale`) through `options()` and returns the chart.
 * None of them can disable the TradingView attribution logo: that option is
 * deliberately left out, see the chart class. The trait relies on the host
 * class providing `options()` ([\ConsoleTVs\Charts\Classes\BaseChart]).
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Lightweightcharts\Chart;
 *     $chart->displayGrid(false)->timeVisible(true)->layoutColors('#131722', '#d1d4dc');
 *
 * @see \ConsoleTVs\Charts\Classes\Lightweightcharts\Chart
 */
trait Chart
{
    /**
     * Shows or hides both axes (Lightweight Charts `rightPriceScale.visible`
     * and `timeScale.visible`).
     *
     * Example:
     *
     *     $chart->displayAxes(false);
     *
     * @param bool $axes True to show the price and time axes.
     *
     * @return static
     */
    public function displayAxes(bool $axes): static
    {
        return $this->options([
            'rightPriceScale' => ['visible' => $axes],
            'timeScale' => ['visible' => $axes],
        ]);
    }

    /**
     * Shows or hides the vertical and horizontal grid lines (Lightweight
     * Charts `grid.vertLines.visible` and `grid.horzLines.visible`).
     *
     * Example:
     *
     *     $chart->displayGrid(false);
     *
     * @param bool $grid True to show the grid.
     *
     * @return static
     */
    public function displayGrid(bool $grid): static
    {
        return $this->options([
            'grid' => [
                'vertLines' => ['visible' => $grid],
                'horzLines' => ['visible' => $grid],
            ],
        ]);
    }

    /**
     * Shows the time of day on the time axis and the crosshair (Lightweight
     * Charts `timeScale.timeVisible`). It only matters when the labels are
     * UTC timestamps; day strings carry no time.
     *
     * Example:
     *
     *     $chart->timeVisible(true);
     *
     * @param bool $visible True to show hours and minutes.
     *
     * @return static
     */
    public function timeVisible(bool $visible): static
    {
        return $this->options([
            'timeScale' => ['timeVisible' => $visible],
        ]);
    }

    /**
     * Sets the chart background and the color of the axis texts (Lightweight
     * Charts `layout.background` as a solid color, and `layout.textColor`),
     * which is how a dark theme is made.
     *
     * Example:
     *
     *     $chart->layoutColors('#131722', '#d1d4dc');
     *
     * @param string $background CSS color of the background.
     * @param string $text       CSS color of the axis labels.
     *
     * @return static
     */
    public function layoutColors(string $background, string $text): static
    {
        return $this->options([
            'layout' => [
                'background' => ['type' => 'solid', 'color' => $background],
                'textColor' => $text,
            ],
        ]);
    }
}
