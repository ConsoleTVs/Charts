<?php

use ConsoleTVs\Charts\Classes\Chartjs;
use Livewire\Component;
use Livewire\Livewire;

// Covers the component inside a real Livewire render (Livewire is a dev dependency): the chart keeps its stable
// id across re-renders, sits in a wire:ignore wrapper, and a Livewire dispatch() carries the update payload in the
// shape the charts:update listener of the script expects.

/**
 * Livewire component of the tests: builds its chart on every render (a chart object cannot be a public Livewire
 * property) with a fixed id, and can push new data to the browser without re-rendering.
 */
class LivewireChartStub extends Component
{
    /** Value of the single dataset, changed by `bump()`. */
    public int $value = 1;

    /** Renders the chart component with a fixed id so re-renders keep the same element and globals. */
    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <x-charts::chart :chart="$this->chart()" class="mychart" />
        </div>
        BLADE;
    }

    /** Builds the chart for the current state; the id is fixed, as the docs require in Livewire. */
    public function chart(): Chartjs\Chart
    {
        $chart = (new Chartjs\Chart)->id('livewire_sales')->labels(['Jan', 'Feb']);
        $chart->dataset('Users', 'line', [$this->value, 2]);

        return $chart;
    }

    /** Changes the data and pushes it to the chart in the browser with a `charts:update` browser event. */
    public function bump(): void
    {
        $this->value++;
        $this->dispatch('charts:update', ...$this->chart()->updatePayload());
    }
}

it('renders the chart component inside a Livewire component with a wire:ignore wrapper', function () {
    Livewire::test(LivewireChartStub::class)
        ->assertSeeHtml('<div wire:ignore data-charts class="mychart">')
        ->assertSeeHtml('id="livewire_sales"')
        ->assertSeeHtml('function livewire_sales_update(payload)');
});

it('keeps the same chart id after a re-render', function () {
    Livewire::test(LivewireChartStub::class)
        ->call('$refresh')
        ->assertSeeHtml('id="livewire_sales"')
        ->assertSeeHtml('livewire_sales_onupdate');
});

it('dispatches the update payload as a charts:update event', function () {
    Livewire::test(LivewireChartStub::class)
        ->call('bump')
        ->assertDispatched('charts:update', fn (string $event, array $params) => $params['id'] === 'livewire_sales'
            && $params['labels'] === ['Jan', 'Feb']
            && $params['datasets'][0]['data'] === [2, 2]);
});
