<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Highcharts;

/**
 * Fluent Highcharts helpers for [\ConsoleTVs\Charts\Classes\Highcharts\Chart].
 *
 * Each method writes Highcharts options (`xAxis`, `yAxis`, `legend`,
 * `title`, `plotOptions`) through `options()` and returns the chart. The
 * trait relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\BaseChart]).
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Highcharts\Chart;
 *     $chart->title('Sales')->label('Revenue')->labelsRotation(-45);
 *
 * @see \ConsoleTVs\Charts\Classes\Highcharts\Chart
 */
trait Chart
{
    /**
     * Shows or hides both axes (Highcharts `visible` on `xAxis` and `yAxis`).
     *
     * Example:
     *
     *     $chart->displayAxes(false);
     *
     * @param bool $axes True to show the axes.
     *
     * @return static
     */
    public function displayAxes(bool $axes): static
    {
        return $this->options([
            'xAxis' => [
                'visible' => $axes,
            ],
            'yAxis' => [
                'visible' => $axes,
            ],
        ]);
    }

    /**
     * Shows or hides the legend, the list of series names (Highcharts
     * `legend.enabled`).
     *
     * Example:
     *
     *     $chart->displayLegend(false);
     *
     * @param bool $legend True to show the legend.
     *
     * @return static
     */
    public function displayLegend(bool $legend): static
    {
        return $this->options([
            'legend' => [
                'enabled' => $legend,
            ],
        ]);
    }

    /**
     * Rotates the category labels of the x axis, useful when long labels
     * overlap (Highcharts `xAxis.labels.rotation`).
     *
     * Example:
     *
     *     $chart->labelsRotation(-45);
     *
     * @param float $angle Degrees; negative values rotate counter clockwise.
     *
     * @return static
     */
    public function labelsRotation(float $angle): static
    {
        return $this->options([
            'xAxis' => [
                'labels' => [
                    'rotation' => $angle,
                ],
            ],
        ]);
    }

    /**
     * Hides or restores the legend and the axes at once.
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
     * Sets the text printed next to the y axis (Highcharts
     * `yAxis.title.text`).
     *
     * Example:
     *
     *     $chart->label('Revenue');
     *
     * @param string $label The axis title.
     *
     * @return static
     */
    public function label(string $label): static
    {
        return $this->options([
            'yAxis' => [
                'title' => [
                    'text' => $label,
                ],
            ],
        ]);
    }

    /**
     * Sets the chart title (Highcharts `title.text`), replacing the empty
     * title the constructor installs.
     *
     * Example:
     *
     *     $chart->title('Sales');
     *
     * @param string $title The title text.
     *
     * @return static
     */
    public function title(string $title): static
    {
        return $this->options([
            'title' => [
                'text' => $title,
            ],
        ]);
    }

    /**
     * Turns pie series into doughnuts by cutting out the center (Highcharts
     * `plotOptions.pie.innerSize`).
     *
     * Example:
     *
     *     $chart->doughnut();   // 50% hole
     *     $chart->doughnut(70); // thinner ring
     *
     * @param int $size Size of the hole as a percentage of the pie diameter.
     *
     * @return static
     */
    public function doughnut(int $size = 50): static
    {
        return $this->options([
            'plotOptions' => [
                'pie' => [
                    'innerSize' => "{$size}%",
                ],
            ],
        ]);
    }
}
