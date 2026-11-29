<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Billboard;

use Illuminate\Support\Collection;

/**
 * Fluent Billboard.js dataset helpers for
 * [\ConsoleTVs\Charts\Classes\Billboard\Dataset]. `color()` and `axis()` write
 * the two dataset options the script reads (`data.colors` and `data.axes`)
 * through `options()`. The trait relies on the host class providing
 * `options()` ([\ConsoleTVs\Charts\Classes\DatasetClass]).
 *
 * Example:
 *
 *     $chart->dataset('Users', 'bar', [1, 2, 3])->color('#3490DC')->axis('y2');
 *
 * @see \ConsoleTVs\Charts\Classes\Billboard\Dataset
 */
trait Dataset
{
    /**
     * Sets the series color (Billboard.js `data.colors`).
     *
     * For slice types (`pie`, `donut`, ...) pass a list: the color at each
     * position colors the slice at the same position. A Collection is
     * converted to an array.
     *
     * Example:
     *
     *     $dataset->color('#3490DC');
     *     $dataset->color(['#3490DC', '#E3342F']); // two pie slices
     *
     * @param string|array<int|string, mixed>|Collection<int|string, mixed> $color A CSS color, or a list of colors for slices.
     *
     * @return static
     */
    public function color(string|array|Collection $color): static
    {
        if ($color instanceof Collection) {
            $color = $color->toArray();
        }

        return $this->options([
            'color' => $color,
        ]);
    }

    /**
     * Plots the series against the left (`y`) or the right (`y2`) value axis
     * (Billboard.js `data.axes`). The right axis stays hidden until the chart
     * shows it with `options(['axis' => ['y2' => ['show' => true]]])`.
     *
     * Example:
     *
     *     $dataset->axis('y2');
     *
     * @param string $axis Either `y` or `y2`.
     *
     * @return static
     */
    public function axis(string $axis): static
    {
        return $this->options([
            'axis' => $axis,
        ]);
    }
}
