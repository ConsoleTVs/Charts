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
                let chartData = {{ $chart->id }}.getChartData("json");
                var payload = {{ $chart->id }}_unpack(data);
                chartData.dataset = payload.datasets;
                if (payload.labels) {
                    chartData.categories = [{category: payload.labels}];
                }
                {{ $chart->id }}.setChartData(chartData, "json");
        });
    };
    @endif
    @include('charts::init')
</script>
