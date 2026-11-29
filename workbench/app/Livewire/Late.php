<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Livewire page with NO chart on the first load: its only chart (`c2`) arrives in
 * the response to a button click. With `?hook=1` the layout includes
 * `charts::livewire` (the documented workaround); without it the page shows what
 * happens when nothing registered the hook before the chart arrived.
 */
#[Layout('workbench::layouts.app')]
class Late extends Component
{
    /** Library key taken from the URL. */
    public string $lib = '';

    /** Whether the chart is part of the HTML yet. */
    public bool $late = false;

    /** Keeps the library key from the route. */
    public function mount(string $lib): void
    {
        $this->lib = $lib;
    }

    /** Makes the next render include the chart. */
    public function showLate(): void
    {
        $this->late = true;
    }

    /** Renders the button and, once toggled, the chart. */
    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <button id="show-late" wire:click="showLate">Show late chart</button>
            @if ($late)
                <div style="width: 500px">
                    <x-charts::chart :chart="\Workbench\App\Support\Demo::chart($lib, 'c2')" />
                </div>
            @endif
        </div>
        BLADE;
    }
}
