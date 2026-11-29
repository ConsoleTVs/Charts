<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Lightweightcharts;

/**
 * Fluent Lightweight Charts dataset helpers for
 * [\ConsoleTVs\Charts\Classes\Lightweightcharts\Dataset]. Each helper writes
 * series options through `options()`. They depend on the series type, so
 * call `dataset()` with the final type first. The trait relies on the host
 * class providing `options()` and the `$type` property
 * ([\ConsoleTVs\Charts\Classes\DatasetClass]).
 *
 * Example:
 *
 *     $chart->dataset('Price', 'candlestick', $ohlc)->candleColors('#26a69a', '#ef5350')->pane(0);
 *
 * @see \ConsoleTVs\Charts\Classes\Lightweightcharts\Dataset
 */
trait Dataset
{
    /**
     * Sets the main color of the series. The option it writes depends on the
     * series type: `lineColor` for `area`, `topLineColor` for `baseline` and
     * `color` for every other type (`line`, `histogram`). Use [candleColors()]
     * for `bar` and `candlestick` series.
     *
     * Example:
     *
     *     $dataset->color('#3490DC');
     *
     * @param string $color A CSS color.
     *
     * @return static
     */
    public function color(string $color): static
    {
        $option = match (strtolower($this->type)) {
            'area' => 'lineColor',
            'baseline' => 'topLineColor',
            default => 'color',
        };

        return $this->options([
            $option => $color,
        ]);
    }

    /**
     * Sets the colors of rising and falling `bar` and `candlestick` points
     * (Lightweight Charts `upColor`, `downColor` and, for candles, the wick
     * and border colors, which follow them).
     *
     * Example:
     *
     *     $dataset->candleColors('#26a69a', '#ef5350');
     *
     * @param string $up   Color of points that closed above their open.
     * @param string $down Color of points that closed below their open.
     *
     * @return static
     */
    public function candleColors(string $up, string $down): static
    {
        return $this->options([
            'upColor' => $up,
            'downColor' => $down,
            'wickUpColor' => $up,
            'wickDownColor' => $down,
            'borderUpColor' => $up,
            'borderDownColor' => $down,
        ]);
    }

    /**
     * Draws the series in another pane of the chart (the paneIndex argument of
     * `chart.addSeries()`), for example a volume histogram under the price.
     * Pane 0 is the main pane; the script creates missing panes.
     *
     * Example:
     *
     *     $chart->dataset('Volume', 'histogram', $volumes)->pane(1);
     *
     * @param int $pane Zero based pane index.
     *
     * @return static
     */
    public function pane(int $pane): static
    {
        return $this->options([
            'pane' => $pane,
        ]);
    }
}
