<?php

namespace ConsoleTVs\Charts\Classes\Fusioncharts;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Fusioncharts\Dataset as DatasetFeatures;
use Illuminate\Support\Collection;

/**
 * One FusionCharts `dataset` entry (`seriesName`, `renderAs`, `data`).
 *
 * Every value is wrapped as `{"value": v}`. For the single series types in
 * [$specialDatasets] (pie and doughnut) each value also gets its label and an
 * optional color. The `color()` helper comes from the
 * [\ConsoleTVs\Charts\Features\Fusioncharts\Dataset] trait.
 *
 * Example:
 *
 *     $chart->labels(['Chrome', 'Firefox'])
 *         ->dataset('Browsers', 'pie2d', [70, 30])
 *         ->color(['#E3342F', '#3490DC']);
 *
 * @see Chart
 * @see \ConsoleTVs\Charts\Features\Fusioncharts\Dataset
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Lowercase types whose values are formatted as `{label, value, color}`
     * points, which is what FusionCharts' single series charts expect.
     *
     * Example:
     *
     *     $dataset->specialDatasets[] = 'pie3d';
     *
     * @var array<int, string>
     */
    public $specialDatasets = ['pie2d', 'doughnut2d'];

    /**
     * Creates a FusionCharts dataset. It only forwards to the parent
     * constructor and sets no default options.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\Fusioncharts\Dataset('Users', 'column2d', [1, 2]);
     *
     * @param string $name   Series name, printed as `seriesName`.
     * @param string $type   FusionCharts type, e.g. `column2d`, `line`, `pie2d`; case is ignored.
     * @param array  $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);
    }

    /**
     * Formats the dataset as a FusionCharts dataset object.
     *
     * The options come first and `data`, `seriesName` and `renderAs`
     * (lowercased type) are written last.
     *
     * Example:
     *
     *     (new Dataset('Users', 'Column2D', [1, 2]))->format(['a', 'b']);
     *     // ['data' => [['value' => 1], ['value' => 2]], 'seriesName' => 'Users', 'renderAs' => 'column2d']
     *
     * @param array $labels The chart labels, used by the pie like types.
     *
     * @return array
     */
    public function format(array $labels = [])
    {
        return array_merge($this->options, [
            'data'       => $this->formatValues($labels),
            'seriesName' => $this->name,
            'renderAs'   => strtolower($this->type),
        ]);
    }

    /**
     * Wraps the values in the objects FusionCharts expects.
     *
     * Types in [$specialDatasets] give `{label, value}` plus a `color` taken
     * from [getColors()] when there are colors. The label is read with
     * `$labels[$key]`, so such a dataset needs as many labels as values. Every
     * other type gives `{value}` only.
     *
     * Example:
     *
     *     // 'column2d' with [1, 2]:   [['value' => 1], ['value' => 2]]
     *     // 'pie2d' with [70] and label 'Chrome':
     *     //   [['label' => 'Chrome', 'value' => 70, 'color' => '#22292F']]
     *
     * @param array $labels The chart labels, matched to the values by position.
     *
     * @return array
     */
    protected function formatValues(array $labels)
    {
        $values = Collection::make($this->values);

        if (in_array(strtolower($this->type), $this->specialDatasets)) {
            $colors = $this->getColors($labels);

            return $values->map(function ($value, $key) use ($colors, $labels) {
                $val = [
                    'label' => $labels[$key],
                    'value' => $value,
                ];

                if ($colors->count() > 0) {
                    $val['color'] = $colors->get($key);
                }

                return $val;
            })->toArray();
        }

        return $values->map(function ($value) {
            return [
                'value' => $value,
            ];
        })->toArray();
    }

    /**
     * Returns one color per label for the pie like types.
     *
     * Starts from the `color` option (a list set with `color()`), then fills
     * every missing position with [$undefinedColor].
     *
     * Example:
     *
     *     // color option ['#E3342F'], two labels
     *     // getColors(['a', 'b'])->all() => ['#E3342F', '#22292F']
     *
     * @param array $labels The chart labels; their count is the number of colors returned.
     *
     * @return Collection
     */
    protected function getColors(array $labels)
    {
        $colors = Collection::make(array_key_exists('color', $this->options) ? $this->options['color'] : []);

        while ($colors->count() < count($labels)) {
            $colors->push($this->undefinedColor);
        }

        return $colors;
    }
}
