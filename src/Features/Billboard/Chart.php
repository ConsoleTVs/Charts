<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Billboard;

use Illuminate\Support\Collection;

/**
 * Fluent Billboard.js helpers for [\ConsoleTVs\Charts\Classes\Billboard\Chart].
 *
 * Each method writes `bb.generate()` options (`title`, `legend`, `tooltip`,
 * `axis`, `color`, `donut`) through `options()` and returns the chart. The
 * trait relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\BaseChart]).
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Billboard\Chart;
 *     $chart->title('Sales')->label('Revenue')->legendPosition('right')->colors(['#3490DC', '#E3342F']);
 *
 * @see \ConsoleTVs\Charts\Classes\Billboard\Chart
 */
trait Chart
{
    /**
     * Sets the chart title (Billboard.js `title.text`), drawn above the plot.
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
     * Shows or hides the legend, the list of series names (Billboard.js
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
     * Moves the legend around the plot area, using the Billboard.js `legend.position`
     * option. The legend must be shown, see [displayLegend()].
     *
     * Example:
     *
     *     $chart->legendPosition('right');
     *
     * @param string $position `bottom`, `right` or `inset` (drawn inside the plot).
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
     * Shows or hides the tooltip that appears on hover (Billboard.js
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
    public function tooltip(bool $tooltip): static
    {
        return $this->options([
            'tooltip' => [
                'show' => $tooltip,
            ],
        ]);
    }

    /**
     * Shows or hides both axes, with their ticks and labels (Billboard.js
     * `axis.x.show` and `axis.y.show`).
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
            'axis' => [
                'x' => ['show' => $axes],
                'y' => ['show' => $axes],
            ],
        ]);
    }

    /**
     * Names the y axis, with the name drawn outside the axis, centered
     * (Billboard.js `axis.y.label`).
     *
     * Example:
     *
     *     $chart->label('Revenue');
     *
     * @param string $label The axis name.
     *
     * @return static
     */
    public function label(string $label): static
    {
        return $this->options([
            'axis' => [
                'y' => [
                    'label' => [
                        'text' => $label,
                        'position' => 'outer-middle',
                    ],
                ],
            ],
        ]);
    }

    /**
     * Sets the color palette used for series (or slices) without their own
     * [\ConsoleTVs\Charts\Features\Billboard\Dataset::color()] (Billboard.js
     * `color.pattern`).
     *
     * A Collection is converted to an array. Calling it again merges by
     * position, so a shorter list only replaces the first colors.
     *
     * Example:
     *
     *     $chart->colors(['#3490DC', '#E3342F', '#38C172']);
     *
     * @param array<int, string>|Collection<int, string> $colors CSS colors, used in order.
     *
     * @return static
     */
    public function colors(array|Collection $colors): static
    {
        if ($colors instanceof Collection) {
            $colors = $colors->all();
        }

        return $this->options([
            'color' => [
                'pattern' => $colors,
            ],
        ]);
    }

    /**
     * Sets the text shown in the hole of `donut` series (Billboard.js
     * `donut.title`). Use it with a `donut` dataset; other types ignore it.
     *
     * Example:
     *
     *     $chart->donut('Visits');
     *
     * @param string $title The text, drawn in the middle; `\n` starts a new line.
     *
     * @return static
     */
    public function donut(string $title): static
    {
        return $this->options([
            'donut' => [
                'title' => $title,
            ],
        ]);
    }
}
