<?php

namespace ConsoleTVs\Charts\Features\Echarts;

/**
 * Fluent ECharts helpers for [\ConsoleTVs\Charts\Classes\Echarts\Chart].
 *
 * Each method writes ECharts options (`legend`, `tooltip`, `xAxis`,
 * `title`, `toolbox`, ...) through `options()` and returns the chart. The
 * trait relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\BaseChart]) and, for [theme()], the `$theme`
 * property of the Echarts chart.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Echarts\Chart;
 *     $chart->title('Sales')->label('Revenue')->tooltip(true)->export();
 *
 * @see \ConsoleTVs\Charts\Classes\Echarts\Chart
 */
trait Chart
{
    /**
     * Shows or hides the legend, the list of series names (ECharts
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
    public function displayLegend(bool $legend)
    {
        return $this->options([
            'legend' => [
                'show' => $legend,
            ],
        ]);
    }

    /**
     * Shows or hides the tooltip that appears on hover (ECharts
     * `tooltip.show`).
     *
     * Example:
     *
     *     $chart->tooltip(false);
     *
     * @param bool $tooltip True to show the tooltip.
     *
     * @return static
     */
    public function tooltip(bool $tooltip)
    {
        return $this->options([
            'tooltip' => [
                'show' => $tooltip,
            ],
        ]);
    }

    /**
     * Names the y axis, with the name centered along the axis (ECharts
     * `yAxis.name` and `yAxis.nameLocation`).
     *
     * Example:
     *
     *     $chart->label('Revenue');
     *
     * @param string $label The axis name.
     *
     * @return static
     */
    public function label(string $label)
    {
        return $this->options([
            'yAxis' => [
                'name'         => $label,
                'nameLocation' => 'middle',
            ],
        ]);
    }

    /**
     * Strips the chart down to the bare plot: hides axes, legend, axis
     * labels and grid lines, or brings them back.
     *
     * It calls [displayAxes()] and [displayLegend()] and then sets
     * `axisLabel.show` and `splitLine.show` on both axes, all to the opposite
     * of the argument.
     *
     * Example:
     *
     *     $chart->minimalist();      // hide everything but the series
     *     $chart->minimalist(false); // show it all again
     *
     * @param bool $minimalist True to hide the extras, false to show them.
     *
     * @return static
     */
    public function minimalist(bool $minimalist = true)
    {
        $this->displayAxes(!$minimalist);
        $this->displayLegend(!$minimalist);

        return $this->options([
            'xAxis' => [
                'axisLabel' => [
                    'show' => !$minimalist,
                ],
                'splitLine' => [
                    'show' => !$minimalist,
                ],
            ],
            'yAxis' => [
                'axisLabel' => [
                    'show' => !$minimalist,
                ],
                'splitLine' => [
                    'show' => !$minimalist,
                ],
            ],
        ]);
    }

    /**
     * Shows or hides both axes, with their lines and ticks (ECharts
     * `show`, `axisLine.show` and `axisTick.show` on `xAxis` and `yAxis`).
     *
     * Example:
     *
     *     $chart->displayAxes(false);
     *
     * @param bool $display True to show the axes.
     *
     * @return static
     */
    public function displayAxes(bool $display)
    {
        return $this->options([
            'xAxis' => [
                'show'     => $display,
                'axisLine' => [
                    'show' => $display,
                ],
                'axisTick' => [
                    'show' => $display,
                ],
            ],
            'yAxis' => [
                'show'     => $display,
                'axisLine' => [
                    'show' => $display,
                ],
                'axisTick' => [
                    'show' => $display,
                ],
            ],
        ]);
    }

    /**
     * Adds the ECharts toolbox with a "save as image" button.
     *
     * The `$export` argument is accepted but not read: the toolbox is always
     * enabled, so `export(false)` does not remove it.
     *
     * Example:
     *
     *     $chart->export();
     *     $chart->export(true, 'Download PNG');
     *
     * @param bool   $export Currently unused.
     * @param string $title  Tooltip text of the save button.
     *
     * @return static
     */
    public function export(bool $export = true, string $title = ' ')
    {
        return $this->options([
            'toolbox' => [
                'show'    => true,
                'feature' => [
                    'saveAsImage' => [
                        'title' => $title,
                    ],
                ],
            ],
        ]);
    }

    /**
     * Sets the chart title and its text style (ECharts `title`).
     *
     * Example:
     *
     *     $chart->title('Sales');
     *     $chart->title('Sales', 18, '#333', false, 'Arial, sans-serif');
     *
     * @param string $title       The title text.
     * @param int    $font_size   Font size in pixels.
     * @param string $color       CSS font color.
     * @param bool   $bold        Written as `textStyle.fontWeight`, so `true` is sent as a boolean.
     * @param string $font_family CSS font family list.
     *
     * @return static
     */
    public function title(
        string $title,
        int $font_size = 14,
        string $color = '#666',
        bool $bold = true,
        string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif"
    ) {
        return $this->options([
            'title' => [
                'show'      => true,
                'text'      => $title,
                'textStyle' => [
                    'fontFamily' => $font_family,
                    'fontSize'   => $font_size,
                    'color'      => $color,
                    'fontWeight' => $bold,
                ],
            ],
        ]);
    }

    /**
     * Sets the ECharts theme name passed to `echarts.init()`.
     *
     * Unlike the other helpers it does not touch `options()`: it stores the
     * name in the chart's public `$theme` property. The theme must be built
     * in (`dark`) or registered in the page's JavaScript with
     * `echarts.registerTheme()`.
     *
     * Example:
     *
     *     $chart->theme('dark');
     *
     * @param string $theme Theme name.
     *
     * @return static
     */
    public function theme(string $theme)
    {
        $this->theme = $theme;

        return $this;
    }
}
