<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Fusioncharts;

use Illuminate\Support\Collection;

/**
 * Fluent FusionCharts dataset helpers for
 * [\ConsoleTVs\Charts\Classes\Fusioncharts\Dataset]. The only helper is
 * `color()`, which stores one dataset option through `options()`. The trait
 * relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\DatasetClass]).
 *
 * Example:
 *
 *     $chart->dataset('Browsers', 'pie2d', [70, 30])->color(['#E3342F', '#3490DC']);
 *
 * @see \ConsoleTVs\Charts\Classes\Fusioncharts\Dataset
 */
trait Dataset
{
    /**
     * Sets the dataset color.
     *
     * Only the pie like types (`pie2d`, `doughnut2d`) read it: they take one
     * color per point from a list. For other types the option is stored but
     * has no visible effect. A Collection is converted to an array.
     *
     * Example:
     *
     *     $dataset->color(['#E3342F', '#3490DC']);
     *
     * @param string|array<int|string, mixed>|Collection<int|string, mixed> $color A list of CSS colors, one per label.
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
