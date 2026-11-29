<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Apexcharts;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Apexcharts\Dataset as DatasetFeatures;

/**
 * One ApexCharts `series` entry. Options are ApexCharts series options
 * (`color`, `zIndex`, ...) printed next to `name`, `type` and `data`.
 *
 * Values are passed through untouched, so a dataset can hold the richer point
 * shapes ApexCharts accepts, such as `['x' => 'Jan', 'y' => 10]` or, for
 * candlesticks, `['x' => 'Jan', 'y' => [open, high, low, close]]`. Remember
 * that datasets shorter than the labels are padded with the number `0`.
 *
 * Example:
 *
 *     $chart->labels(['Jan', 'Feb'])
 *         ->dataset('Users', 'column', [10, 20])->color('#3490DC');
 *
 * @see Chart
 * @see \ConsoleTVs\Charts\Features\Apexcharts\Dataset
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Creates an ApexCharts dataset. It only forwards to the parent
     * constructor and sets no default options.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\Apexcharts\Dataset('Users', 'column', [1, 2]);
     *
     * @param string $name   Series name, printed as `name`.
     * @param string $type   ApexCharts series type, e.g. `line`, `area`, `column`, `pie`; printed as given, so use ApexCharts' own casing (`radialBar`).
     * @param array<int|string, mixed> $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);
    }

    /**
     * Formats the dataset as an ApexCharts series object.
     *
     * The options come first and `data`, `name` and `type` are written last,
     * so they cannot be overridden by an option. The values are re-indexed so
     * they always encode as a JSON list.
     *
     * Example:
     *
     *     (new Dataset('Users', 'column', [1, 2]))->format();
     *     // ['data' => [1, 2], 'name' => 'Users', 'type' => 'column']
     *
     * @param array<int|string, mixed> $labels Unused: the labels are added to the chart options instead.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function format(array $labels = []): array
    {
        return array_merge($this->options, [
            'data' => array_values($this->values),
            'name' => $this->name,
            'type' => $this->type,
        ]);
    }
}
