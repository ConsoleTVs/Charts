{{--
    FusionCharts script.

    Variables: $chart, the chart object (an instance of the FusionCharts Chart class).
    Output: a <script> that defines `function <id>_create(data, labels)`, which
    builds the chart with new FusionCharts().render(), assigns it to `window.<id>`, sets
    `<id>_rendered` and hides the loader; `function <id>_update(payload)` (the shared live and refresh update); in API mode (`$chart->api_url`) also
    `var <id>_refresh = function (url)`. It ends with `charts::init`, which
    defines `<id>_rendered`, `<id>_api_url`, `<id>_unpack` and `<id>_load` and
    triggers the first render. The FusionCharts 4 library (core and charts module) must
    already be loaded on the page. A chart left by an earlier run of the script is
    disposed before the new one is created.
--}}
<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        @if ($chart->type)
            let {{ $chart->id }}_type = {!! $chart->jsonEncodeForScript($chart->type) !!};
        @else
            let {{ $chart->id }}_type = data[0].renderAs;
        @endif
        if (!{!! $chart->jsonEncodeForScript($chart->keepType) !!}.includes({{ $chart->id }}_type)) {
            {{ $chart->id }}_type = {!! $chart->jsonEncodeForScript($chart->comboType) !!}
        }
        FusionCharts.ready(function () {
            if (window.{{ $chart->id }} && window.{{ $chart->id }}.dispose) {
                window.{{ $chart->id }}.dispose();
            }
            window.{{ $chart->id }} = new FusionCharts({
                type: {{ $chart->id }}_type,
                renderAt: "{{ $chart->id }}",
                dataFormat: 'json',
                {!! $chart->formatContainerOptions('js', true) !!}
                dataSource: {
                    categories: [{
                        category: labels || {!! $chart->formatLabels() !!}
                    }],
                    dataset: data,
                    chart: {!! $chart->formatOptions(true) !!}
                }
            }).render();
        });
    }
    function {{ $chart->id }}_update(payload) {
        let chartData = {{ $chart->id }}.getChartData("json");
        chartData.dataset = payload.datasets;
        if (payload.labels) {
            chartData.categories = [{category: payload.labels}];
        }
        {{ $chart->id }}.setChartData(chartData, "json");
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
