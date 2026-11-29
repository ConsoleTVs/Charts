{{--
    ApexCharts script.

    Variables: $chart, the chart object (an instance of the ApexCharts Chart class).
    Output: a <script> that defines `function <id>_apply(options, data, labels)`
    (puts the datasets and labels into an ApexCharts options object: a plain
    list and `labels` for the circular types, `series` and `xaxis.categories`
    for the others) and `function <id>_create(data, labels)`, which builds the
    chart with `new ApexCharts()`, renders it, assigns it to `window.<id>`, sets
    `<id>_rendered` and hides the loader; `function <id>_update(payload)` (the shared live and refresh update); in API mode (`$chart->api_url`) also
    `var <id>_refresh = function (url)`, which calls `updateOptions()`. It ends
    with `charts::init`, which defines `<id>_rendered`, `<id>_api_url`,
    `<id>_unpack` and `<id>_load` and triggers the first render. The ApexCharts 8
    library itself must already be loaded on the page. A chart left by an
    earlier run of the script is destroyed first.
--}}
<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_apply(options, data, labels) {
        if ({!! $chart->jsonEncodeForScript(\ConsoleTVs\Charts\Classes\Apexcharts\Chart::CIRCULAR_TYPES) !!}.indexOf(options.chart.type) !== -1) {
            options.series = data.length ? data[0].data : [];
            if (labels) {
                options.labels = labels;
            }
        } else {
            options.series = data;
            if (labels) {
                options.xaxis = Object.assign({}, options.xaxis, {categories: labels});
            }
        }
        return options;
    }
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        if (window.{{ $chart->id }} && window.{{ $chart->id }}.destroy) {
            window.{{ $chart->id }}.destroy();
        }
        window.{{ $chart->id }} = new ApexCharts(document.getElementById("{{ $chart->id }}"), {{ $chart->id }}_apply({
            {!! $chart->formatOptions(false, true) !!}
        }, data, labels));
        window.{{ $chart->id }}.render();
    }
    function {{ $chart->id }}_update(payload) {
        {{ $chart->id }}.updateOptions({{ $chart->id }}_apply(
            {chart: {type: {{ $chart->id }}.w.config.chart.type}},
            payload.datasets,
            payload.labels
        ));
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
