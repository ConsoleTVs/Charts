{{--
    Lightweight Charts container.

    Variables: $chart, the chart object (an instance of the Lightweightcharts Chart class).
    Output: a `<div>` with id `$chart->id` that the chart is drawn in, then the
    spinner from `charts::loader`. The element is sized by the chart's height
    and width. Defines no JavaScript globals; the script view finds the element
    by id.
--}}
<div id="{{ $chart->id }}" {!! $chart->formatContainerOptions('css') !!}>
</div>
@include('charts::loader')
