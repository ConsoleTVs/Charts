<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Highcharts;

use Illuminate\Support\Collection;

/**
 * Fluent Highcharts dataset helpers for
 * [\ConsoleTVs\Charts\Classes\Highcharts\Dataset]. The only helper is
 * `color()`, which stores one series option through `options()`. The trait
 * relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\DatasetClass]).
 *
 * Example:
 *
 *     $chart->dataset('Users', 'column', [1, 2, 3])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Classes\Highcharts\Dataset
 */
trait Dataset
{
    /**
     * Sets the dataset color.
     *
     * It is stored as the `color` series option. Pie series also read it as a
     * list with one color per point. A Collection is converted to an array.
     *
     * Example:
     *
     *     $dataset->color('#3490DC');
     *     $dataset->color(['#E3342F', '#3490DC']); // pie: one per slice
     *
     * @param string|array<int|string, mixed>|Collection<int|string, mixed> $color A CSS color, or a list of colors.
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
}
