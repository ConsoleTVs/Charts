<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Components;

use ConsoleTVs\Charts\Classes\BaseChart;
use Illuminate\View\Component;

/**
 * Blade component `<x-charts::chart>`: renders a chart's container and script
 * in one tag, inside a wrapper element that Livewire leaves alone.
 *
 * It is registered by [\ConsoleTVs\Charts\ChartsServiceProvider] under the
 * `charts` component namespace, so it needs no `use` or manual registration.
 * The wrapper `<div>` carries `wire:ignore` (a plain unknown attribute when
 * Livewire is not installed), so Livewire's DOM morphing never rebuilds the
 * chart element on a re-render, and receives every extra attribute you pass
 * (`class`, `style`, `id`, `data-*`, ...) through the component attribute bag.
 * [BaseChart::container()] and [BaseChart::script()] keep working unchanged
 * for apps that print them by hand.
 *
 * Example:
 *
 *     <x-charts::chart :chart="$chart" class="rounded border p-4" />
 *
 * @see BaseChart
 * @see \ConsoleTVs\Charts\ChartsServiceProvider
 */
class Chart extends Component
{
    /**
     * The chart the component renders. Blade fills it from the `:chart`
     * attribute and exposes it as `$chart` in the view
     * `charts::components.chart`; rendering never modifies it.
     *
     * Example:
     *
     *     $component = new \ConsoleTVs\Charts\Components\Chart($chart);
     *     $component->chart === $chart; // true
     *
     * @var BaseChart
     */
    public BaseChart $chart;

    /**
     * Creates the component for a chart. Blade passes the `:chart` attribute
     * here; it is stored in [$chart] and is then available in the view.
     *
     * Example:
     *
     *     new \ConsoleTVs\Charts\Components\Chart($chart);
     *
     * @param BaseChart $chart The chart to render; it is not modified.
     */
    public function __construct(BaseChart $chart)
    {
        $this->chart = $chart;
    }

    /**
     * Returns the name of the view that prints the wrapper, the chart
     * container and the chart script.
     *
     * A view name (not a `View` object) is what Blade's class components
     * accept for a view that lives in a package namespace; Laravel resolves it
     * and passes the public properties, here `$chart`, to it.
     *
     * Example:
     *
     *     (new Chart($chart))->render(); // "charts::components.chart"
     *
     * @return string
     */
    public function render(): string
    {
        return 'charts::components.chart';
    }
}
