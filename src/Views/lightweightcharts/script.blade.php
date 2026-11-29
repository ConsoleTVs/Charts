{{--
    Lightweight Charts script.

    Variables: $chart, the chart object (an instance of the Lightweightcharts Chart class).
    Output: a <script> that defines `var <id>_series` (the series API objects,
    in dataset order; kept when the script runs twice, because the chart it
    belongs to is kept), `function <id>_fill(data)` (adds, reuses or removes
    series so there is one per dataset, then calls `setData()` on each) and
    `function <id>_create(data)`, which builds the chart with
    `LightweightCharts.createChart()`, assigns it to `window.<id>`, sets
    `<id>_rendered` and hides the loader; `function <id>_update(payload)` (the shared live and refresh update); in API mode (`$chart->api_url`) also
    `var <id>_refresh = function (url)`, which calls `<id>_fill()` again. It
    ends with `charts::init`, which defines `<id>_rendered`, `<id>_api_url`,
    `<id>_unpack` and `<id>_load` and triggers the first render. The Lightweight
    Charts 5 standalone library must already be loaded on the page. The labels
    are already the point times inside each dataset, so `<id>_create` ignores
    its second argument. A chart left by an earlier run of the script is removed
    first. The chart options keep `layout.attributionLogo` on, which the
    TradingView license requires (credit and link to tradingview.com).
--}}
<script {!! $chart->displayScriptAttributes() !!}>
    var {{ $chart->id }}_series = window.{{ $chart->id }}_series || [];
    function {{ $chart->id }}_fill(data) {
        var chart = window.{{ $chart->id }};
        data.forEach(function (item, index) {
            var series = {{ $chart->id }}_series[index];
            if (!series || series.seriesType().toLowerCase() !== item.type) {
                if (series) {
                    chart.removeSeries(series);
                }
                var definition = LightweightCharts[item.type.charAt(0).toUpperCase() + item.type.slice(1) + 'Series'];
                if (!definition) {
                    throw new Error('Unknown Lightweight Charts series type "' + item.type + '"');
                }
                series = chart.addSeries(definition, Object.assign({}, item.options), item.pane);
                {{ $chart->id }}_series[index] = series;
            }
            series.setData(item.data);
        });
        // A refresh with fewer datasets must remove the old extra series.
        {{ $chart->id }}_series.splice(data.length).forEach(function (series) {
            chart.removeSeries(series);
        });
        chart.timeScale().fitContent();
    }
    function {{ $chart->id }}_create(data) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        {{-- Browsers expose the container element as window.<id> until it is replaced, and an element has its own
             remove(): test for a chart-only method so the container is never removed by mistake. --}}
        if (window.{{ $chart->id }} && window.{{ $chart->id }}.removeSeries) {
            window.{{ $chart->id }}.remove();
        }
        {{ $chart->id }}_series = [];
        window.{{ $chart->id }} = LightweightCharts.createChart(document.getElementById("{{ $chart->id }}"), {
            {!! $chart->formatOptions(false, true) !!}
        });
        {{ $chart->id }}_fill(data);
    }
    function {{ $chart->id }}_update(payload) {
        {{ $chart->id }}_fill(payload.datasets);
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
