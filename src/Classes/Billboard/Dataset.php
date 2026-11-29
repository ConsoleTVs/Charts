<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Billboard;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Billboard\Dataset as DatasetFeatures;

/**
 * One Billboard.js series, formatted as the `columns` the script turns into
 * `data.columns`, `data.types`, `data.colors` and `data.axes`.
 *
 * Most types give one column named after the dataset. Slice types (`pie`,
 * `donut`, `gauge`, `polar`) give one column per label, because Billboard.js
 * draws every slice as its own series (see [$sliceTypes]). Options other than
 * `color` (a color, or a list of colors for slices) and `axis` (`y` or `y2`)
 * are ignored by the script.
 *
 * Example:
 *
 *     $chart->labels(['Chrome', 'Firefox'])
 *         ->dataset('Browsers', 'donut', [70, 30]);
 *
 * @see Chart
 * @see \ConsoleTVs\Charts\Features\Billboard\Dataset
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Lowercase series types that Billboard.js draws one column per slice
     * for. Their values are paired with the chart labels instead of being
     * kept as one column.
     *
     * Example:
     *
     *     $dataset->sliceTypes[] = 'custom-slice';
     *
     * @var array<int, string>
     */
    public array $sliceTypes = ['pie', 'donut', 'gauge', 'polar'];

    /**
     * Creates a Billboard.js dataset. It only forwards to the parent
     * constructor and sets no default options.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\Billboard\Dataset('Users', 'bar', [1, 2]);
     *
     * @param string $name   Series name, the first item of the column and its legend text.
     * @param string $type   Billboard.js type, e.g. `line`, `spline`, `bar`, `area`, `pie`, `donut`; case is ignored.
     * @param array<int|string, mixed> $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);
    }

    /**
     * Formats the dataset as `{columns, type, ...options}`.
     *
     * `columns` is a list of Billboard.js columns, each `[name, ...values]`.
     * A normal dataset has one, named after the dataset. A slice type has one
     * per value, named after its label (`#<position>` when the label is
     * missing). `columns` and `type` (lowercased) are written last, so an
     * option cannot override them.
     *
     * Example:
     *
     *     (new Dataset('Users', 'Bar', [1, 2]))->format(['a', 'b']);
     *     // ['columns' => [['Users', 1, 2]], 'type' => 'bar']
     *
     *     (new Dataset('Share', 'pie', [70, 30]))->format(['Chrome', 'Firefox']);
     *     // ['columns' => [['Chrome', 70], ['Firefox', 30]], 'type' => 'pie']
     *
     * @param array<int|string, mixed> $labels The chart labels, used as slice names by slice types.
     *
     * @return array<string, mixed>
     */
    #[\Override]
    public function format(array $labels = []): array
    {
        $type = strtolower($this->type);
        $values = array_values($this->values);

        $columns = [[$this->name, ...$values]];
        if (in_array($type, $this->sliceTypes, true)) {
            $columns = array_map(
                fn (mixed $value, int $index): array => [$labels[$index] ?? '#'.$index, $value],
                $values,
                array_keys($values)
            );
        }

        return array_merge($this->options, [
            'columns' => $columns,
            'type' => $type,
        ]);
    }
}
