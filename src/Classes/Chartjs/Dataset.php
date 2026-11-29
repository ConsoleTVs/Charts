<?php

namespace ConsoleTVs\Charts\Classes\Chartjs;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Chartjs\Dataset as DatasetFeatures;

/**
 * One Chart.js series. Its options are Chart.js dataset options
 * (`borderColor`, `fill`, `lineTension`, ...), printed next to `data`,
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
     * @param array  $values One value per label.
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
     * written last, so an option named like one of them cannot override it.
     *
     * Example:
     *
     *     (new Dataset('Users', 'line', [1, 2]))->format();
     *     // ['borderWidth' => 2, 'data' => [1, 2], 'label' => 'Users', 'type' => 'line']
     *
     * @return array
     */
    public function format()
    {
        return array_merge($this->options, [
            'data'  => $this->values,
            'label' => $this->name,
            'type'  => $this->type,
        ]);
    }
}
