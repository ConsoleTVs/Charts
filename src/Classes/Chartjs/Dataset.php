<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Chartjs;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Chartjs\Dataset as DatasetFeatures;

/**
 * One Chart.js series. Its options are Chart.js dataset options
 * (`borderColor`, `fill`, `tension`, ...), printed next to `data`,
 * `label` and `type`.
 *
 * The helpers (`color()`, `backgroundColor()`, `fill()`, ...) come from the
 * [\ConsoleTVs\Charts\Features\Chartjs\Dataset] trait.
 *
 * Example:
 *
 *     $chart->dataset('Users', 'bar', [1, 2, 3])
 *         ->backgroundColor(['#E3342F', '#3490DC', '#38C172']);
 *
 * @see Chart
 * @see \ConsoleTVs\Charts\Features\Chartjs\Dataset
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Creates a Chart.js dataset with a default `borderWidth` of 2.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\Chartjs\Dataset('Users', 'line', [1, 2, 3]);
     *     $dataset->options; // ['borderWidth' => 2]
     *
     * @param string $name   Series name, printed as `label`.
     * @param string $type   Chart.js type, e.g. `line`, `bar`, `pie`.
     * @param array<int|string, mixed>  $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);

        $this->options([
            'borderWidth' => 2,
        ]);
    }

    /**
     * Formats the dataset as a Chart.js dataset object.
     *
     * The dataset options come first and `data`, `label` and `type` are
     * written after them, so an option named `data` or `type` cannot override
     * them. The exception is `label`: an explicit `label` option (set with
     * `label()` or `options(['label' => ...])`) wins over the dataset name,
     * which is only the fallback.
     *
     * Example:
     *
     *     (new Dataset('Users', 'line', [1, 2]))->format();
     *     // ['borderWidth' => 2, 'data' => [1, 2], 'label' => 'Users', 'type' => 'line']
     *
     *     (new Dataset('Users', 'line', [1, 2]))->label('Active users')->format()['label'];
     *     // "Active users"
     *
     * @param array<int|string, mixed> $labels Unused: Chart.js takes the labels from the chart, not the dataset.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function format(array $labels = []): array
    {
        return array_merge($this->options, [
            'data'  => $this->values,
            'label' => $this->options['label'] ?? $this->name,
            'type'  => $this->type,
        ]);
    }
}
