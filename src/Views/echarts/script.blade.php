<script {!! $chart->displayScriptAttributes() !!}>
    function {{ $chart->id }}_create(data, labels) {
        {{ $chart->id }}_rendered = true;
        document.getElementById("{{ $chart->id }}_loader").style.display = 'none';
        window.{{ $chart->id }} = echarts.init(document.getElementById("{{ $chart->id }}"),{!! $chart->jsonEncodeForScript($chart->theme) !!});
		window.{{ $chart->id }}.setOption({
            series: data,
            {!! $chart->formatOptions(false, true) !!}
        });
        if (labels) {
            window.{{ $chart->id }}.setOption({xAxis: {data: labels}});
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
                var option = {series: payload.datasets};
                if (payload.labels) {
                    option.xAxis = {data: payload.labels};
                }
                {{ $chart->id }}.setOption(option);
            });
    };
    @endif
    @include('charts::init')
</script>
