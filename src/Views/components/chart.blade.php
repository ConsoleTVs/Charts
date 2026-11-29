{{--
    Chart component, used as <x-charts::chart :chart="$chart" />.

    Variables: $chart, the chart object; $attributes, the extra attributes of
    the tag.
    Output: a <div wire:ignore data-charts> wrapper (with the extra attributes)
    holding the chart container and the chart script. `wire:ignore` keeps
    Livewire's DOM morphing from touching the chart element; it is an ignored
    attribute when Livewire is not installed. `data-charts` marks the wrapper
    for `charts::livewire`, which, when Livewire is installed, is included here
    too (its script runs once per page) so a chart that a later Livewire
    response inserts gets its script executed. Defines the JavaScript globals of
    the script view.
--}}
<div wire:ignore data-charts {{ $attributes }}>
{!! $chart->container() !!}
{!! $chart->script() !!}
@if (class_exists(\Livewire\Livewire::class))
@include('charts::livewire')
@endif
</div>
