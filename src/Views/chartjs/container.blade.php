{{--
    Chart.js container.

    Variables: $chart, the chart object (an instance of the Chart.js Chart class).
    Output: a `<canvas>` with id `$chart->id` that the chart is drawn in, then the
    spinner from `charts::loader`. The element is sized by the chart's height
    and width. Defines no JavaScript globals; the script view finds the element
    by id.
--}}
<canvas style="display: none;" id="{{ $chart->id }}" {!! $chart->formatContainerOptions('html') !!}></canvas>
@include('charts::loader')