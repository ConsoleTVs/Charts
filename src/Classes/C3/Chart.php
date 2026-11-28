<?php

namespace ConsoleTVs\Charts\Classes\C3;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\C3\Chart as ChartFeatures;
use ConsoleTVs\Charts\Support\Json;
use Illuminate\Support\Collection;

/**
 * C3 support is dropped in 8.0.0.
 *
 * @deprecated Deprecated since 6.11.0, removed in 8.0.0 (C3 is effectively unmaintained upstream). Use another library.
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * C3 dataset class.
     *
     * @var object
     */
    public $dataset = Dataset::class;

    /**
     * Initiates the C3 Line Chart.
     *
     * @return self
     */
    public function __construct()
    {
        parent::__construct();

        $this->container = 'charts::c3.container';
        $this->script = 'charts::c3.script';

        return $this;
    }

    /**
     * Formats the datasets as the C3 `data` object (`columns`, `type`, `types`).
     *
     * Works without datasets (API mode before any data is added): `type` is
     * then null and `types` empty. Uses the same encoder as [BaseChart], so
     * Raw values and the script safe escaping behave the same.
     *
     * @return string
     */
    public function formatDatasets()
    {
        $datasets = Collection::make($this->datasets);

        return Json::encode([
            'columns' => Collection::make($this->datasets)
                ->each(function ($dataset) {
                    $dataset->matchValues(count($this->labels));
                })
                ->map(function ($dataset) {
                    return $dataset->format($this->labels);
                })
                ->toArray(),
            'type'  => $datasets->first()?->type,
            'types' => $datasets->mapWithKeys(function ($d) {
                return [$d->name => $d->type];
            })->toArray(),
        ], self::SCRIPT_JSON_FLAGS);
    }
}
