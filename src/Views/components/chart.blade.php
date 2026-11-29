{{--
    Chart component, used as <x-charts::chart :chart="$chart" />.

    Variables: $chart, the chart object; $attributes, the extra attributes of
    the tag.
    Output: a <div wire:ignore> wrapper (with the extra attributes) holding the
    chart container and the chart script. `wire:ignore` keeps Livewire's DOM
    morphing from touching the chart element; it is an ignored attribute when
    Livewire is not installed. Defines the JavaScript globals of the script view.
--}}
<div wire:ignore {{ $attributes }}>
{!! $chart->container() !!}
{!! $chart->script() !!}
</div>
