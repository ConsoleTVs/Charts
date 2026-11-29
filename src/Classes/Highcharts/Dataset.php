<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Highcharts;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Highcharts\Dataset as DatasetFeatures;
use Illuminate\Support\Arr;
use Illuminate\Support\Collection;

/**
 * One Highcharts `series` entry. Options are Highcharts series options
 * printed next to `data`, `name` and `type`.
 *
 * `pie` series get `{name, y, color}` points built from the labels, see
 * [$specialDatasets]. The `color()` helper comes from the
 * [\ConsoleTVs\Charts\Features\Highcharts\Dataset] trait.
 *
 * Example:
 *
 *     $chart->labels(['Chrome', 'Firefox'])
 *         ->dataset('Browsers', 'pie', [70, 30]);
 *
 * @see Chart
 * @see \ConsoleTVs\Charts\Features\Highcharts\Dataset
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Lowercase series types whose values are formatted as `{name, y, color}`
     * points using the chart labels instead of as a plain list.
     *
     * Example:
     *
     *     $dataset->specialDatasets[] = 'funnel';
     *
     * @var array<int, string>
     */
    public array $specialDatasets = ['pie'];

    /**
     * Creates a Highcharts dataset. It only forwards to the parent
     * constructor and sets no default options.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\Highcharts\Dataset('Users', 'column', [1, 2]);
     *
     * @param string $name   Series name, printed as `name`.
     * @param string $type   Highcharts series type, e.g. `line`, `column`, `pie`; case is ignored.
     * @param array<int|string, mixed>  $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);
    }

    /**
     * Formats the dataset as a Highcharts series object.
     *
     * The options come first and `data`, `name` and `type` (lowercased) are
     * written last.
     *
     * Example:
     *
     *     (new Dataset('Users', 'Column', [1, 2]))->format(['a', 'b']);
     *     // ['data' => [1, 2], 'name' => 'Users', 'type' => 'column']
     *
     * @param array<int|string, mixed> $labels The chart labels, used by `pie` series.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function format(array $labels = []): array
    {
        return array_merge($this->options, [
            'data' => $this->formatValues($labels),
            'name' => $this->name,
            'type' => strtolower($this->type),
        ]);
    }

    /**
     * Returns the values in the shape Highcharts expects for this series type.
     *
     * Types in [$specialDatasets] give `{name, y}` points (a missing label
     * gives a null name) plus a `color` from [getColors()] when there are
     * colors. Other types keep the plain list.
     *
     * Example:
     *
     *     // 'pie' with [70, 30] and labels ['Chrome', 'Firefox']
     *     // => [['name' => 'Chrome', 'y' => 70, 'color' => '#22292F'], ['name' => 'Firefox', 'y' => 30, 'color' => '#22292F']]
     *
     * @param array<int|string, mixed> $labels The chart labels, matched to the values by position.
     *
     * @return array<int|string, mixed>
     */
    protected function formatValues(array $labels): array
    {
        if (in_array(strtolower($this->type), $this->specialDatasets)) {
            $colors = $this->getColors($labels);

            return Collection::make($this->values)
                ->map(function ($value, $key) use ($colors, $labels) {
                    $val = [
                        'name' => $labels[$key] ?? null,
                        'y'    => $value,
                    ];

                    if ($colors->count() > 0) {
                        $val['color'] = $colors->get($key);
                    }

                    return $val;
                })->toArray();
        }

        return $this->values;
    }

    /**
     * Returns one color per label for pie series.
     *
     * Starts from the `color` option (a list set with `color()`), then fills
     * every missing position with [$undefinedColor].
     *
     * Example:
     *
     *     // color option ['#E3342F'], two labels
     *     // getColors(['a', 'b'])->all() => ['#E3342F', '#22292F']
     *
     * @param array<int|string, mixed> $labels The chart labels; their count is the number of colors returned.
     *
     * @return Collection<int|string, mixed>
     */
    protected function getColors(array $labels): Collection
    {
        $colors = Collection::make(Arr::wrap($this->options['color'] ?? []));

        while ($colors->count() < count($labels)) {
            $colors->push($this->undefinedColor);
        }

        return $colors;
    }
}
