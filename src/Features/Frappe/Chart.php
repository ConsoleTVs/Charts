<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Frappe;

/**
 * Fluent Frappe Charts helpers for [\ConsoleTVs\Charts\Classes\Frappe\Chart].
 *
 * Each method writes one Frappe Charts constructor option (`title`,
 * `barOptions`, `lineOptions`, ...) through `options()` and returns the
 * chart. The trait relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\BaseChart]).
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Frappe\Chart;
 *     $chart->title('Sales')->stacked(true)->valuesOverPoints(true);
 *
 * @see \ConsoleTVs\Charts\Classes\Frappe\Chart
 */
trait Chart
{
    /**
     * Sets the title printed above the chart (Frappe `title`), replacing
     * any previous one.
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
            'title' => $title,
        ]);
    }

    /**
     * Sets how much empty space separates the bars of an axis chart (Frappe
     * `barOptions.spaceRatio`).
     *
     * Example:
     *
     *     $chart->spaceRatio(0.5);
     *
     * @param float $space Fraction of the bar width left empty; the library default here is 0.75.
     *
     * @return static
     */
    public function spaceRatio(float $space = 0.75): static
    {
        return $this->options([
            'barOptions' => [
                'spaceRatio' => $space,
            ],
        ]);
    }

    /**
     * Stacks the bars of the datasets on top of each other (Frappe
     * `barOptions.stacked`).
     *
     * Example:
     *
     *     $chart->stacked(true);
     *
     * @param bool $stacked True to stack the bars.
     *
     * @return static
     */
    public function stacked(bool $stacked): static
    {
        return $this->options([
            'barOptions' => [
                'stacked' => $stacked,
            ],
        ]);
    }

    /**
     * Makes the chart navigable with the arrow keys, highlighting the active
     * data point (Frappe `isNavigable`).
     *
     * Example:
     *
     *     $chart->isNavigable(true);
     *
     * @param bool $value True to enable keyboard navigation.
     *
     * @return static
     */
    public function isNavigable(bool $value): static
    {
        return $this->options([
            'isNavigable' => $value,
        ]);
    }

    /**
     * Prints the data values above the bars or dots of an axis chart (Frappe
     * `valuesOverPoints`).
     *
     * Example:
     *
     *     $chart->valuesOverPoints(true);
     *
     * @param bool $value True to show the values.
     *
     * @return static
     */
    public function valuesOverPoints(bool $value): static
    {
        return $this->options([
            'valuesOverPoints' => $value,
        ]);
    }

    /**
     * Hides the dots drawn on every point of a line chart.
     *
     * Frappe Charts 2 replaced `lineOptions.hideDots` with the inverted
     * `lineOptions.showDots` (and hides the dots by default), so this writes
     * `showDots` with the opposite value: `hideDots(false)` makes the dots
     * visible.
     *
     * Example:
     *
     *     $chart->hideDots(true); // options: ['lineOptions' => ['showDots' => false]]
     *
     * @param bool $value True to hide the dots.
     *
     * @return static
     */
    public function hideDots(bool $value): static
    {
        return $this->options([
            'lineOptions' => [
                'showDots' => !$value,
            ],
        ]);
    }

    /**
     * Hides the line of line charts and keeps only the dots (Frappe
     * `lineOptions.hideLine`). It does not touch the dots, see [hideDots()].
     *
     * Example:
     *
     *     $chart->hideLine(true); // options: ['lineOptions' => ['hideLine' => true]]
     *
     * @param bool $value True to hide.
     *
     * @return static
     */
    public function hideLine(bool $value): static
    {
        return $this->options([
            'lineOptions' => [
                'hideLine' => $value,
            ],
        ]);
    }

    /**
     * Colors the line with a gradient following the values (Frappe
     * `lineOptions.heatline`).
     *
     * Example:
     *
     *     $chart->heatline(true);
     *
     * @param bool $value True to enable the heatline.
     *
     * @return static
     */
    public function heatline(bool $value): static
    {
        return $this->options([
            'lineOptions' => [
                'heatline' => $value,
            ],
        ]);
    }
}
