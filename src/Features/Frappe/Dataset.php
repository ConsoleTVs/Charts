<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Frappe;

/**
 * Fluent Frappe Charts dataset helpers for
 * [\ConsoleTVs\Charts\Classes\Frappe\Dataset]. The only helper is `color()`,
 * which stores one dataset option through `options()`. The trait relies on
 * the host class providing `options()` ([\ConsoleTVs\Charts\Classes\DatasetClass]).
 *
 * Example:
 *
 *     $chart->dataset('Users', 'bar', [1, 2, 3])->color('#3490DC');
 *
 * @see \ConsoleTVs\Charts\Classes\Frappe\Dataset
 */
trait Dataset
{
    /**
     * Sets the color of the dataset.
     *
     * Frappe reads colors from one chart level list, so the value is not
     * printed on the dataset: [\ConsoleTVs\Charts\Classes\Frappe\Chart::formatOptions()]
     * collects it into `colors`, in dataset order.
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
