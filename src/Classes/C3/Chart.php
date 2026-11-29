<?php

namespace ConsoleTVs\Charts\Classes\C3;

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Features\C3\Chart as ChartFeatures;
use ConsoleTVs\Charts\Support\Json;
use Illuminate\Support\Collection;

/**
 * Chart rendered with the C3 JavaScript library (`c3.generate()`).
 *
 * C3 wants a single `data` object (`columns`, `type`, `types`) instead of a
 * list of series, which is why [formatDatasets()] is overridden. The fluent
 * helpers (`legend()`, `grid()`, `tooltip()`) come from the
 * [\ConsoleTVs\Charts\Features\C3\Chart] trait. C3 ignores labels sent by the
 * API payload.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\C3\Chart;
 *     $chart->labels(['Jan', 'Feb']);
 *     $chart->dataset('Users', 'line', [10, 20]);
 *     $chart->legend(false);
 *
 * @see \ConsoleTVs\Charts\Features\C3\Chart
 *
 * @deprecated Deprecated since 6.11.0, removed in 8.0.0 (C3 is effectively unmaintained upstream). Use another library.
 */
class Chart extends BaseChart
{
    use ChartFeatures;

    /**
     * The dataset class [dataset()] instantiates, the C3 [Dataset]. It is
     * redeclared public here, so you can swap in your own subclass.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'line', [1, 2]) instanceof \ConsoleTVs\Charts\Classes\C3\Dataset; // true
     *
     * @var class-string<\ConsoleTVs\Charts\Classes\DatasetClass>
     */
    public $dataset = Dataset::class;

    /**
     * Creates a C3 chart wired to the `charts::c3.container` and
     * `charts::c3.script` views. C3 ships no default options.
     *
     * The method ends with `return $this`, which PHP ignores for
     * constructors; it is kept to avoid touching behavior.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\C3\Chart;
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
     * Example:
     *
     *     $chart->labels(['a', 'b'])->dataset('Users', 'line', [1, 2]);
     *     $chart->formatDatasets();
     *     // {"columns":[["Users",1,2]],"type":"line","types":{"Users":"line"}}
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
