{{--
    Chart.js script.

    Variables: $chart, the chart object (an instance of the Chart.js Chart class).
    Output: a <script> that defines `function <id>_create(data, labels)`, which
    builds the chart with new Chart(), assigns it to `window.<id>`, sets
    `<id>_rendered` and hides the loader; `function <id>_update(payload)` (the shared live and refresh update); in API mode (`$chart->api_url`) also
    `var <id>_refresh = function (url)`. It ends with `charts::init`, which
    defines `<id>_rendered`, `<id>_api_url`, `<id>_unpack` and `<id>_load` and
    triggers the first render. The Chart.js 4 library itself must already be loaded
    on the page. An existing Chart.js chart on the same canvas (a re-run after a
    Turbo or Livewire swap) is destroyed first, because Chart.js refuses to draw
    twice on one canvas.
--}}

@foreach ($chart->plugins as $plugin)
    @include($chart->pluginsViews[$plugin])
@endforeach

<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        document.getElementById("{{ $chart->id }}").style.display = 'block';
        var canvas = document.getElementById("{{ $chart->id }}");
        var existing = Chart.getChart(canvas);
        if (existing) {
            existing.destroy();
        }
        window.{{ $chart->id }} = new Chart(canvas.getContext("2d"), {
            type: {!! $chart->type ? $chart->jsonEncodeForScript($chart->type) : 'data[0].type' !!},
            data: {
                labels: labels || {!! $chart->formatLabels() !!},
                datasets: data
            },
            options: {!! $chart->formatOptions(true) !!},
            plugins: {!! $chart->formatPlugins(true) !!}
        });
    }
    function {{ $chart->id }}_update(payload) {
        if (payload.labels) {
            {{ $chart->id }}.data.labels = payload.labels;
        }
        {{ $chart->id }}.data.datasets = payload.datasets;
        {{ $chart->id }}.update();
    }
    @if ($chart->api_url)
    var {{ $chart->id }}_refresh = function (url) {
        document.getElementById("{{ $chart->id }}").style.display = 'none';
        document.getElementById("{{ $chart->id }}_loader").style.display = 'flex';
        if (typeof url !== 'undefined') {
            {{ $chart->id }}_api_url = url;
        }
        fetch({{ $chart->id }}_api_url)
            .then(data => data.json())
            .then(data => {
                document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
                document.getElementById("{{ $chart->id }}").style.display = 'block';
                {{ $chart->id }}_update({{ $chart->id }}_unpack(data));
            });
    };
    @endif
@include('charts::init')

</script>
