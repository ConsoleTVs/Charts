{{--
    Billboard.js script.

    Variables: $chart, the chart object (an instance of the Billboard Chart class).
    Output: a <script> that defines `function <id>_data(series)` (turns the
    formatted datasets into the Billboard.js `data` columns, types, colors and
    axes) and `function <id>_create(data, labels)`, which builds the chart with
    bb.generate(), assigns it to `window.<id>`, sets `<id>_rendered` and hides
    the loader; `function <id>_update(payload)` (the shared live and refresh update); in API mode (`$chart->api_url`) also
    `var <id>_refresh = function (url)`, which calls `load()` with
    `unload: true`. It ends with `charts::init`, which defines `<id>_rendered`,
    `<id>_api_url`, `<id>_unpack` and `<id>_load` and triggers the first render.
    The Billboard.js 4 library (the bundle with D3, and its CSS) must already be
    loaded on the page. A chart left by an earlier run of the script is
    destroyed first.
--}}
<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_data(series) {
        var data = {columns: [], types: {}, colors: {}, axes: {}};
        series.forEach(function (item) {
            item.columns.forEach(function (column, index) {
                data.columns.push(column);
                data.types[column[0]] = item.type;
                if (item.color) {
                    data.colors[column[0]] = Array.isArray(item.color) ? item.color[index] : item.color;
                }
                if (item.axis) {
                    data.axes[column[0]] = item.axis;
                }
            });
        });
        return data;
    }
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        if (window.{{ $chart->id }} && window.{{ $chart->id }}.destroy) {
            window.{{ $chart->id }}.destroy();
        }
        window.{{ $chart->id }} = bb.generate({
            bindto: "#{{ $chart->id }}",
            data: {{ $chart->id }}_data(data),
            {!! $chart->formatOptions(false, true) !!}
        });
        if (labels) {
            window.{{ $chart->id }}.categories(labels);
        }
    }
    function {{ $chart->id }}_update(payload) {
        var update = {{ $chart->id }}_data(payload.datasets);
        if (payload.labels) {
            update.categories = payload.labels;
        }
        // unload: a refresh with fewer datasets must remove the old extra series.
        update.unload = true;
        {{ $chart->id }}.load(update);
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
