<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes;

use Illuminate\Support\Collection;

/**
 * One data series of a chart: a name, a type and one value per label.
 *
 * You rarely instantiate it yourself; [BaseChart::dataset()] creates the
 * library specific subclass (`<Lib>\Dataset`) and returns it. The subclass
 * adds fluent helpers such as `color()` and implements `format()`, which
 * converts the dataset to the array the JavaScript library expects.
 *
 * Library specific settings live in the free form [$options] array, which
 * `format()` merges into the output. Every setter returns the dataset.
 *
 * Example:
 *
 *     $chart->dataset('Users', 'line', [10, 20, 30])
 *         ->color('#3490DC')
 *         ->options(['borderWidth' => 3]);
 *
 * @see BaseChart::dataset()
 */
class DatasetClass
{
    /**
     * The series name, shown in legends and tooltips. It is the first
     * constructor argument and defaults to `Undefined`.
     *
     * Example:
     *
     *     $dataset = new DatasetClass('Users', 'line', [1, 2]);
     *     $dataset->name; // "Users"
     *
     * @var string
     */
    public string $name = 'Undefined';

    /**
     * The series type as the JavaScript library names it, for example `line`,
     * `bar` or `pie`. Library subclasses lowercase it when formatting where
     * the library is case sensitive.
     *
     * Example:
     *
     *     $dataset->type('bar');
     *     $dataset->type; // "bar"
     *
     * @var string
     */
    public string $type = '';

    /**
     * The series values, one per chart label.
     *
     * Values shorter than the labels are padded with zeros by
     * [matchValues()] when the chart is formatted.
     *
     * Example:
     *
     *     $dataset->values([1, 2, 3]);
     *     $dataset->values; // [1, 2, 3]
     *
     * @var array<int|string, mixed>
     */
    public array $values = [];

    /**
     * Library specific series options, merged into the formatted dataset.
     *
     * Use [options()] to change it; the library helpers (`color()`, `fill()`,
     * ...) are thin wrappers around it. The keys must be the option names of
     * the JavaScript library.
     *
     * Example:
     *
     *     $dataset->options(['borderWidth' => 3]);
     *     $dataset->options; // ['borderWidth' => 3]
     *
     * @var array<string, mixed>
     */
    public array $options = [];

    /**
     * Color used for pie like points (Fusioncharts, Highcharts) that have no
     * explicit color, a dark grey by default.
     *
     * Example:
     *
     *     $dataset->undefinedColor = '#CCCCCC';
     *
     * @var string
     */
    public string $undefinedColor = '#22292F';

    /**
     * Creates a dataset with the given name, type and values.
     *
     * Subclasses seed their default options here.
     *
     * Example:
     *
     *     $dataset = new DatasetClass('Users', 'line', [10, 20, 30]);
     *
     * @param string $name   Series name.
     * @param string $type   Series type, e.g. `line`.
     * @param array<int|string, mixed>  $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        $this->name = $name;
        $this->type = $type;
        $this->values = $values;
    }

    /**
     * Sets the series type, replacing the one given to the constructor.
     *
     * Example:
     *
     *     $dataset->type('bar');
     *
     * @param string $type Series type as the JavaScript library names it.
     *
     * @return static
     */
    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Replaces the series values.
     *
     * A Collection is converted to a plain array.
     *
     * Example:
     *
     *     $dataset->values(collect([4, 5, 6]));
     *
     * @param array<int|string, mixed>|Collection<int|string, mixed> $values One value per label.
     *
     * @return static
     */
    public function values(array|Collection $values): static
    {
        if ($values instanceof Collection) {
            $values = $values->toArray();
        }

        $this->values = $values;

        return $this;
    }

    /**
     * Sets library specific options on the series.
     *
     * The new options are merged recursively into the current ones; pass
     * `$overwrite = true` to replace them. Lists are merged by index, so a
     * shorter list does not remove trailing entries of a longer one. Values
     * may be [Raw] objects to print JavaScript verbatim.
     *
     * Example:
     *
     *     $dataset->options(['borderDash' => [5, 5]]);
     *     $dataset->options(['borderWidth' => 1], true); // replaces everything
     *
     * @param array<string, mixed>|Collection<string, mixed> $options   Options in the JavaScript library's naming.
     * @param bool             $overwrite Replace the options instead of merging into them.
     *
     * @return static
     */
    public function options(array|Collection $options, bool $overwrite = false): static
    {
        if ($options instanceof Collection) {
            $options = $options->toArray();
        }

        if ($overwrite) {
            $this->options = $options;
        } else {
            $this->options = array_replace_recursive($this->options, $options);
        }

        return $this;
    }

    /**
     * Pads the values with zeros up to the given count, and optionally cuts
     * them down to it.
     *
     * [BaseChart::formatDatasets()] calls it, on a copy of the dataset, with
     * the number of labels, so a dataset shorter than the labels still
     * renders. It mutates [$values] of the dataset it is called on. By default
     * longer datasets are left alone; `$strict` truncates them.
     *
     * Example:
     *
     *     $dataset = new DatasetClass('Users', 'line', [1, 2]);
     *     $dataset->matchValues(4);       // values: [1, 2, 0, 0]
     *     $dataset->matchValues(3, true); // values: [1, 2, 0]
     *
     * @param int  $values Target number of values, normally `count($labels)`.
     * @param bool $strict Also truncate values beyond the target.
     *
     * @return void
     */
    public function matchValues(int $values, bool $strict = false): void
    {
        while (count($this->values) < $values) {
            array_push($this->values, 0);
        }

        if ($strict) {
            $this->values = array_slice($this->values, 0, $values);
        }
    }

    /**
     * Converts the dataset to the array the JavaScript library expects.
     *
     * The base implementation is a neutral shape (`data`, `name`, `type`
     * written after the options); every library dataset overrides it with its
     * own keys. [BaseChart::formatDatasets()] calls it once per dataset with
     * the chart labels and JSON encodes the result, so values may be [Raw]
     * objects. It must not modify the dataset, so repeated calls give the
     * same array.
     *
     * Example:
     *
     *     (new DatasetClass('Users', 'line', [1, 2]))->format();
     *     // ['data' => [1, 2], 'name' => 'Users', 'type' => 'line']
     *
     * @param array<int|string, mixed> $labels The chart labels, for the types that pair values with them.
     *
     * @return array<string, mixed> The formatted dataset, ready for `json_encode()`.
     */
    public function format(array $labels = []): array
    {
        return array_merge($this->options, [
            'data' => $this->values,
            'name' => $this->name,
            'type' => $this->type,
        ]);
    }
}
