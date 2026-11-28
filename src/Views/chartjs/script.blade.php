
@foreach ($chart->plugins as $plugin)
    @include($chart->pluginsViews[$plugin])
@endforeach

<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        document.getElementById("{{ $chart->id }}").style.display = 'block';
        window.{{ $chart->id }} = new Chart(document.getElementById("{{ $chart->id }}").getContext("2d"), {
            type: {!! $chart->type ? $chart->jsonEncodeForScript($chart->type) : 'data[0].type' !!},
            data: {
                labels: labels || {!! $chart->formatLabels() !!},
                datasets: data
            },
            options: {!! $chart->formatOptions(true) !!},
            plugins: {!! $chart->formatPlugins(true) !!}
        });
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
                    {{ $chart->id }}.data.labels = payload.labels;
                }
                {{ $chart->id }}.data.datasets = payload.datasets;
                {{ $chart->id }}.update();
            });
    };
    @endif
@include('charts::init')

</script>
