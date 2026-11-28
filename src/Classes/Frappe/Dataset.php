<?php

namespace ConsoleTVs\Charts\Classes\Frappe;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Frappe\Dataset as DatasetFeatures;

class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Creates a new dataset with the given values.
     *
     * @param string $name
     * @param string $type
     * @param array  $values
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);

        $this->options([]);
    }

    /**
     * Formats the dataset for Frappe.
     *
     * The `color` option is left out: Frappe takes colors from the chart-level
     * `colors` option, which {@see Chart::formatOptions()} builds from it.
     *
     * @return array
     */
    public function format()
    {
        return array_merge(array_diff_key($this->options, ['color' => true]), [
            'values'     => $this->values,
            'name'       => $this->name,
            'chartType'  => $this->type,
        ]);
    }
}
