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
        window.{{ $chart->id }} = new frappe.Chart("#{{ $chart->id }}", {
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
                {{ $chart->id }}.update({labels: payload.labels || {!! $chart->formatLabels() !!}, datasets: payload.datasets});
            });
    };
    @endif
    @include('charts::init')
</script>
