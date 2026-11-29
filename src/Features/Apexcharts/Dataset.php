<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Apexcharts;

/**
 * Fluent ApexCharts dataset helpers for
 * [\ConsoleTVs\Charts\Classes\Apexcharts\Dataset]. The only helper is
 * `color()`, which writes one series option through `options()`. The trait
 * relies on the host class providing `options()`
 * ([\ConsoleTVs\Charts\Classes\DatasetClass]).
 *
 * Example:
 *
 *     $chart->dataset('Users', 'column', [1, 2, 3])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Classes\Apexcharts\Dataset
 */
trait Dataset
{
    /**
     * Sets the series color (ApexCharts series `color`), overriding the chart
     * palette for this series. It has no effect on circular charts, which take
     * their slice colors from the chart's `colors()`.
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
        return $this->options([
            'color' => $color,
        ]);
    }
}
