<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Apexcharts;

use Illuminate\Support\Collection;

/**
 * Fluent ApexCharts helpers for [\ConsoleTVs\Charts\Classes\Apexcharts\Chart].
 *
 * Each method writes ApexCharts options (`title`, `legend`, `xaxis`, `yaxis`,
 * `stroke`, `colors`, `chart.stacked`, ...) through `options()` and returns
 * the chart. The trait relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\BaseChart]).
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Apexcharts\Chart;
 *     $chart->title('Sales')->label('Revenue')->stacked(true)->curve('smooth');
 *
 * @see \ConsoleTVs\Charts\Classes\Apexcharts\Chart
 */
trait Chart
{
    /**
     * Sets the chart title, drawn above the plot, with the ApexCharts `title.text`
     * option; an empty string draws no title.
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
     * Shows or hides the legend, the list of series names (ApexCharts
     * `legend.show`).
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
                'show' => $legend,
            ],
        ]);
    }

    /**
     * Moves the legend around the plot area, using the ApexCharts `legend.position`
     * option. The legend must be shown, see [displayLegend()].
     *
     * Example:
     *
     *     $chart->legendPosition('right');
     *
     * @param string $position `top`, `right`, `bottom` or `left`.
     *
     * @return static
     */
    public function legendPosition(string $position): static
    {
        return $this->options([
            'legend' => [
                'position' => $position,
            ],
        ]);
    }

    /**
     * Shows or hides both axes with their labels, lines and ticks (ApexCharts
     * `xaxis.labels`, `xaxis.axisBorder`, `xaxis.axisTicks` and `yaxis.show`).
     *
     * It targets the single y axis of a default chart; a chart with several
     * `yaxis` entries needs its own `options()`.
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
            'xaxis' => [
                'labels' => ['show' => $axes],
                'axisBorder' => ['show' => $axes],
                'axisTicks' => ['show' => $axes],
            ],
            'yaxis' => [
                'show' => $axes,
            ],
        ]);
    }

    /**
     * Names the y axis with a title drawn beside it, using the ApexCharts
     * `yaxis.title.text` option of the default single y axis.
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
            'yaxis' => [
                'title' => [
                    'text' => $label,
                ],
            ],
        ]);
    }

    /**
     * Stacks the series of `bar`, `column` and `area` charts (ApexCharts
     * `chart.stacked`).
     *
     * Example:
     *
     *     $chart->stacked(true);
     *
     * @param bool $stacked True to stack the series.
     *
     * @return static
     */
    public function stacked(bool $stacked): static
    {
        return $this->options([
            'chart' => [
                'stacked' => $stacked,
            ],
        ]);
    }

    /**
     * Draws bar series horizontally (ApexCharts `plotOptions.bar.horizontal`).
     * It only applies to a chart whose type is `bar`, see [type()].
     *
     * Example:
     *
     *     $chart->type('bar')->horizontal(true);
     *
     * @param bool $horizontal True for horizontal bars.
     *
     * @return static
     */
    public function horizontal(bool $horizontal = true): static
    {
        return $this->options([
            'plotOptions' => [
                'bar' => ['horizontal' => $horizontal],
            ],
        ]);
    }

    /**
     * Shows or hides the toolbar with the zoom, pan and download buttons
     * (ApexCharts `chart.toolbar.show`).
     *
     * Example:
     *
     *     $chart->toolbar(false);
     *
     * @param bool $toolbar True to show the toolbar.
     *
     * @return static
     */
    public function toolbar(bool $toolbar): static
    {
        return $this->options([
            'chart' => [
                'toolbar' => ['show' => $toolbar],
            ],
        ]);
    }

    /**
     * Sets how `line` and `area` series are drawn between points (ApexCharts
     * `stroke.curve`).
     *
     * Example:
     *
     *     $chart->curve('smooth');
     *
     * @param string $curve `smooth`, `straight`, `stepline` or `monotoneCubic`.
     *
     * @return static
     */
    public function curve(string $curve): static
    {
        return $this->options([
            'stroke' => [
                'curve' => $curve,
            ],
        ]);
    }

    /**
     * Sets the color palette, used in order for series, or for the slices of
     * circular charts (ApexCharts `colors`).
     *
     * A Collection is converted to an array. Calling it again merges by
     * position, so a shorter list only replaces the first colors.
     *
     * Example:
     *
     *     $chart->colors(['#3490DC', '#E3342F', '#38C172']);
     *
     * @param array<int, string>|Collection<int, string> $colors CSS colors.
     *
     * @return static
     */
    public function colors(array|Collection $colors): static
    {
        if ($colors instanceof Collection) {
            $colors = $colors->all();
        }

        return $this->options([
            'colors' => $colors,
        ]);
    }
}
