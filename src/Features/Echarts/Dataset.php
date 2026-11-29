<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Echarts;

use Illuminate\Support\Collection;

/**
 * Fluent ECharts dataset helpers for
 * [\ConsoleTVs\Charts\Classes\Echarts\Dataset]. The only helper is `color()`,
 * which writes one series option through `options()`. The trait relies on the
 * host class providing `options()` ([\ConsoleTVs\Charts\Classes\DatasetClass]).
 *
 * Example:
 *
 *     $chart->dataset('Users', 'bar', [1, 2, 3])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Classes\Echarts\Dataset
 */
trait Dataset
{
    /**
     * Sets the series color (ECharts series `color`).
     *
     * A Collection is converted to an array. The dataset is returned so calls
     * chain.
     *
     * Example:
     *
     *     $dataset->color('#3490DC');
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
