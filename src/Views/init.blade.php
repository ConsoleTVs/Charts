{{--
    Shared script bootstrap, included at the end of every script view (inside
    its <script> tag).

    Variables: $chart, the chart object.
    Defines these JavaScript globals, all with `var`/`function` so the script
    can run twice (Turbo, Livewire) without a redeclaration error:
      <id>_rendered  true once the chart exists; guards against double renders.
      <id>_api_url   only in API mode: the URL <id>_refresh() fetches from.
      <id>_unpack    normalizes an API payload (plain datasets, or
                     {labels, datasets}) to {datasets, labels}.
      <id>_load      creates the chart, from inline data or from a fetch of
                     <id>_api_url, unless it already exists or the element is
                     gone. Runs at once when the document is complete, else on
                     the window `load` event, and again on `turbolinks:load`,
                     `turbo:load` and `livewire:navigated`.
    It expects the script view to have defined `<id>_create`.
--}}
var {{ $chart->id }}_rendered = window.{{ $chart->id }}_rendered || false;
@if ($chart->api_url)
var {{ $chart->id }}_api_url = {!! $chart->jsonEncodeForScript($chart->api_url) !!};
@endif
function {{ $chart->id }}_unpack(data) {
    if (data && !Array.isArray(data) && Array.isArray(data.labels) && typeof data.datasets !== 'undefined') {
        return { datasets: data.datasets, labels: data.labels };
    }
    return { datasets: data, labels: null };
}
var {{ $chart->id }}_load = function () {
    if (document.getElementById("{{ $chart->id }}") && !{{ $chart->id }}_rendered) {
        @if ($chart->api_url)
            {{-- Mark as rendered before the async fetch: `load` and `turbo:load`/`turbolinks:load` can both fire on the
                 first visit, and without this both would pass the guard and draw the chart twice. --}}
            {{ $chart->id }}_rendered = true;
            fetch({{ $chart->id }}_api_url)
                .then(data => data.json())
                .then(data => {
                    var payload = {{ $chart->id }}_unpack(data);
                    {{ $chart->id }}_create(payload.datasets, payload.labels);
                });
        @else
            {{ $chart->id }}_create({!! $chart->formatDatasets() !!})
        @endif
    }
};
if (document.readyState === "complete") {
    {{ $chart->id }}_load();
} else {
    window.addEventListener("load", {{ $chart->id }}_load);
}
document.addEventListener("turbolinks:load", {{ $chart->id }}_load);
document.addEventListener("turbo:load", {{ $chart->id }}_load);
document.addEventListener("livewire:navigated", {{ $chart->id }}_load);
