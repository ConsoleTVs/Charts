<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Echarts;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Echarts\Dataset as DatasetFeatures;
use Illuminate\Support\Collection;

/**
 * One ECharts `series` entry. Options are ECharts series options (`color`,
 * `smooth`, `stack`, ...) printed next to `data`, `name` and `type`.
 *
 * `pie` series get a special value format (`{name, value}` pairs built from
 * the labels), see [$specialDatasets].
 *
 * Example:
 *
 *     $chart->labels(['Chrome', 'Firefox'])
 *         ->dataset('Browsers', 'pie', [70, 30]);
 *
 * @see Chart
 * @see \ConsoleTVs\Charts\Features\Echarts\Dataset
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Lowercase series types whose values are formatted as `{name, value}`
     * pairs using the chart labels instead of as a plain list.
     *
     * Example:
     *
     *     $dataset->specialDatasets[] = 'funnel'; // treat funnel series like pie
     *
     * @var array<int, string>
     */
    public array $specialDatasets = ['pie'];

    /**
     * Creates an ECharts dataset. It only forwards to the parent constructor
     * and sets no default options.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\Echarts\Dataset('Users', 'bar', [1, 2]);
     *
     * @param string $name   Series name, printed as `name`.
     * @param string $type   ECharts series type, e.g. `line`, `bar`, `pie`; case is ignored.
     * @param array<int|string, mixed>  $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);
    }

    /**
     * Formats the dataset as an ECharts series object.
     *
     * The options come first and `data`, `name` and `type` (lowercased) are
     * written last, so they cannot be overridden by an option.
     *
     * Example:
     *
     *     (new Dataset('Users', 'Bar', [1, 2]))->format(['a', 'b']);
     *     // ['data' => [1, 2], 'name' => 'Users', 'type' => 'bar']
     *
     * @param array<int|string, mixed> $labels The chart labels, used by `pie` series.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function format(array $labels = []): array
    {
        return array_merge($this->options, [
            'data' => $this->getValues($labels),
            'name' => $this->name,
            'type' => strtolower($this->type),
        ]);
    }

    /**
     * Returns the values in the shape ECharts expects for this series type.
     *
     * Types listed in [$specialDatasets] become `[['name' => label, 'value'
     * => value], ...]`; a missing label gives a null name. Other types keep
     * the plain list.
     *
     * Example:
     *
     *     // for a 'pie' dataset with values [70, 30]
     *     // getValues(['Chrome', 'Firefox'])
     *     // => [['name' => 'Chrome', 'value' => 70], ['name' => 'Firefox', 'value' => 30]]
     *
     * @param array<int|string, mixed> $labels The chart labels, matched to the values by position.
     *
     * @return array<int|string, mixed>
     */
    protected function getValues(array $labels): array
    {
        if (in_array(strtolower($this->type), $this->specialDatasets)) {
            return Collection::make($this->values)
                ->map(function ($value, $key) use ($labels) {
                    return [
                        'name'  => $labels[$key] ?? null,
                        'value' => $value,
                    ];
                })->toArray();
        }

        return $this->values;
    }
}
