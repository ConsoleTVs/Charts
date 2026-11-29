<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Frappe;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Frappe\Dataset as DatasetFeatures;

/**
 * One Frappe Charts dataset (`{name, chartType, values}`).
 *
 * The only helper is `color()` (from the
 * [\ConsoleTVs\Charts\Features\Frappe\Dataset] trait); the color is not
 * printed on the dataset but collected by [Chart::formatOptions()].
 *
 * Example:
 *
 *     $chart->dataset('Users', 'line', [1, 2, 3])->color('#3490DC');
 *
 * @see Chart
 * @see \ConsoleTVs\Charts\Features\Frappe\Dataset
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Creates a Frappe dataset. It only forwards to the parent constructor
     * and starts with no options.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\Frappe\Dataset('Users', 'line', [1, 2]);
     *
     * @param string $name   Series name, printed as `name`.
     * @param string $type   Frappe chart type, e.g. `line`, `bar`, `pie`, `percentage`.
     * @param array<int|string, mixed>  $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);
    }

    /**
     * Formats the dataset for Frappe.
     *
     * The `color` option is left out: Frappe takes colors from the chart-level
     * `colors` option, which {@see Chart::formatOptions()} builds from it.
     *
     * Example:
     *
     *     (new Dataset('Users', 'bar', [1, 2]))->format();
     *     // ['values' => [1, 2], 'name' => 'Users', 'chartType' => 'bar']
     *
     * @param array<int|string, mixed> $labels Unused: Frappe takes the labels from the chart, not the dataset.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function format(array $labels = []): array
    {
        return array_merge(array_diff_key($this->options, ['color' => true]), [
            'values'     => $this->values,
            'name'       => $this->name,
            'chartType'  => $this->type,
        ]);
    }
}
