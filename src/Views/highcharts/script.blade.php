{{--
    Highcharts script.

    Variables: $chart, the chart object (an instance of the Highcharts Chart class).
    Output: a <script> that defines `function <id>_create(data, labels)`, which
    builds the chart with new Highcharts.Chart(), assigns it to `window.<id>`, sets
    `<id>_rendered` and hides the loader; in API mode (`$chart->api_url`) also
    `var <id>_refresh = function (url)`. It ends with `charts::init`, which
    defines `<id>_rendered`, `<id>_api_url`, `<id>_unpack` and `<id>_load` and
    triggers the first render. The Highcharts library itself must already be loaded
    on the page.
--}}
<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        window.{{ $chart->id }} = new Highcharts.Chart("{{ $chart->id }}", {
            series: data,
            {!! $chart->formatOptions(false, true) !!}
        });
        if (labels) {
            window.{{ $chart->id }}.xAxis[0].setCategories(labels);
        }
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
                var payload = {{ $chart->id }}_unpack(data);
                if (payload.labels) {
                    {{ $chart->id }}.xAxis[0].setCategories(payload.labels, false);
                }
                {{ $chart->id }}.update({series: payload.datasets});
            });
    };
    @endif
    @include('charts::init')
</script>
