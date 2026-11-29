{{--
    Frappe Charts script.

    Variables: $chart, the chart object (an instance of the Frappe Charts Chart class).
    Output: a <script> that defines `function <id>_create(data, labels)`, which
    builds the chart with `new window['frappe-charts'].Chart()`, assigns it to `window.<id>`, sets
    `<id>_rendered` and hides the loader; `function <id>_update(payload)` (the shared live and refresh update); in API mode (`$chart->api_url`) also
    `var <id>_refresh = function (url)`. It ends with `charts::init`, which
    defines `<id>_rendered`, `<id>_api_url`, `<id>_unpack` and `<id>_load` and
    triggers the first render. The Frappe Charts 2 library (and its stylesheet) must
    already be loaded on the page; its browser build exposes `window['frappe-charts']`.
--}}
<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_getType(data) {
        var special_datasets = {!! $chart->jsonEncodeForScript($chart->special_datasets) !!};
        for (var i = 0; i < special_datasets.length; i++) {
            for (var k = 0; k < data.length; k++) {
                if (special_datasets[i] == data[k].chartType) {
                    return special_datasets[i];
                }
            }
        }
        return 'axis-mixed';
    }
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        window.{{ $chart->id }} = new window['frappe-charts'].Chart("#{{ $chart->id }}", {
            {!! $chart->formatContainerOptions('js') !!}
            labels: labels || {!! $chart->formatLabels() !!},
            type: {{ $chart->id }}_getType(data),
            data: {
                labels: labels || {!! $chart->formatLabels() !!},
                datasets: data
            },
            {!! $chart->formatOptions(false, true) !!}
        });
    }
    function {{ $chart->id }}_update(payload) {
        {{ $chart->id }}.update({labels: payload.labels || {!! $chart->formatLabels() !!}, datasets: payload.datasets});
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
