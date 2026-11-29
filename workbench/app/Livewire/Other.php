<?php

declare(strict_types=1);

namespace Workbench\App\Livewire;

use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Second Livewire page, with its own chart (`c3`), that [Dashboard] links to and
 * back from with `wire:navigate`.
 */
#[Layout('workbench::layouts.app')]
class Other extends Component
{
    /** Library key taken from the URL. */
    public string $lib = '';

    /** Keeps the library key from the route. */
    public function mount(string $lib): void
    {
        $this->lib = $lib;
    }

    /** Renders a link back to the dashboard and the chart `c3`. */
    public function render(): string
    {
        return <<<'BLADE'
        <div>
            <a id="back" href="/livewire/{{ $lib }}/a" wire:navigate>Back</a>
            <div style="width: 500px">
                <x-charts::chart :chart="\Workbench\App\Support\Demo::chart($lib, 'c3', 2)" />
            </div>
        </div>
        BLADE;
    }
}
