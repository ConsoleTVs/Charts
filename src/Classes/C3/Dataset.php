<?php

namespace ConsoleTVs\Charts\Classes\C3;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\C3\Dataset as DatasetFeatures;

/**
 * One C3 series, formatted as a C3 `columns` row: the name followed by the
 * values.
 *
 * It has no library helpers; the C3 type is set per dataset through the
 * `$type` argument of [\ConsoleTVs\Charts\Classes\BaseChart::dataset()] and
 * collected by [Chart::formatDatasets()].
 *
 * Example:
 *
 *     $dataset = new \ConsoleTVs\Charts\Classes\C3\Dataset('Users', 'line', [1, 2]);
 *     $dataset->format(); // ['Users', 1, 2]
 *
 * @see Chart
 *
 * @deprecated Deprecated since 6.11.0, removed in 8.0.0 (C3 is effectively unmaintained upstream). Use another library.
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Creates a C3 dataset. It only forwards to the parent constructor and
     * sets no default options.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\C3\Dataset('Users', 'bar', [1, 2, 3]);
     *
     * @param string $name   Series name; also the key in C3's `types` map.
     * @param string $type   C3 series type, e.g. `line`, `bar`, `pie`.
     * @param array  $values One value per label.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);
    }

    /**
     * Formats the dataset as a C3 column: `[name, value1, value2, ...]`.
     *
     * Options are not part of a C3 column, so they are ignored.
     *
     * Example:
     *
     *     (new Dataset('Users', 'line', [1, 2]))->format(); // ['Users', 1, 2]
     *
     * @return array
     */
    public function format()
    {
        return array_merge([$this->name], $this->values);
    }
}
