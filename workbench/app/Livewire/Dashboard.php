<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;
use Workbench\App\Support\Demo;

/**
 * Livewire page covering every Livewire scenario of the end-to-end tests: a chart
 * updated by `charts:update`, a re-render that morphs the DOM, a chart that only
 * appears after a toggle, and a `wire:navigate` link to [Other].
 */
#[Layout('workbench::layouts.app')]
class Dashboard extends Component
{
    /** Library key taken from the URL. */
    public string $lib = '';

    /** Counter shown in the page; changing it makes Livewire morph the component's HTML. */
    public int $ticks = 0;

    /** Whether the second chart (`c2`) is part of the HTML, to test charts inserted by a morph. */
    public bool $late = false;

    /** Keeps the library key from the route. */
    public function mount(string $lib): void
    {
        $this->lib = $lib;
    }

    /** Pushes the second data set to the chart in the browser without re-rendering the chart. */
    public function push(): void
    {
        $this->dispatch('charts:update', ...Demo::chart($this->lib, 'c1', 2)->updatePayload());
    }

    /** Re-renders the component: the stable chart id makes the morph hit the same `wire:ignore` element. */
    public function rerender(): void
    {
        $this->ticks++;
    }

    /** Shows the second chart, which then arrives inside a later Livewire response. */
    public function showLate(): void
    {
        $this->late = true;
    }

    /** Renders the page with fresh chart objects, as a real component does (charts are never public properties). */
    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <a id="navigate" href="/livewire/{{ $lib }}/b" wire:navigate>Other page</a>
            <button id="push" wire:click="push">Push</button>
            <button id="rerender" wire:click="rerender">Re-render</button>
            <button id="show-late" wire:click="showLate">Show late chart</button>
            <span id="ticks">{{ $ticks }}</span>
            <div style="width: 500px">
                <x-charts::chart :chart="\Workbench\App\Support\Demo::chart($lib, 'c1')" />
            </div>
            @if ($late)
                <div style="width: 500px">
                    <x-charts::chart :chart="\Workbench\App\Support\Demo::chart($lib, 'c2')" />
                </div>
            @endif
        </div>
        BLADE;
    }
}
