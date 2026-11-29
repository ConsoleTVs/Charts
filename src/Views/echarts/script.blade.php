{{--
    ECharts script.

    Variables: $chart, the chart object (an instance of the ECharts Chart class).
    Output: a <script> that defines `function <id>_create(data, labels)`, which
    builds the chart with echarts.init(), assigns it to `window.<id>`, sets
    `<id>_rendered` and hides the loader; `function <id>_update(payload)` (the shared live and refresh update); in API mode (`$chart->api_url`) also
    `var <id>_refresh = function (url)`. It ends with `charts::init`, which
    defines `<id>_rendered`, `<id>_api_url`, `<id>_unpack` and `<id>_load` and
    triggers the first render. The ECharts 6 library itself must already be loaded
    on the page. An ECharts instance already bound to the element is disposed
    first, because `echarts.init()` warns about a second one.
--}}
<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        var element = document.getElementById("{{ $chart->id }}");
        var existing = echarts.getInstanceByDom(element);
        if (existing) {
            existing.dispose();
        }
        window.{{ $chart->id }} = echarts.init(element, {!! $chart->jsonEncodeForScript($chart->theme) !!});
        window.{{ $chart->id }}.setOption({
            series: data,
            {!! $chart->formatOptions(false, true) !!}
        });
        if (labels) {
            window.{{ $chart->id }}.setOption({xAxis: {data: labels}});
        }
    }
    function {{ $chart->id }}_update(payload) {
        var option = {series: payload.datasets};
        if (payload.labels) {
            option.xAxis = {data: payload.labels};
        }
        // replaceMerge: a refresh with fewer datasets must drop the old extra series.
        {{ $chart->id }}.setOption(option, {replaceMerge: ['series']});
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
