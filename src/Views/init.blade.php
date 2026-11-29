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
      <id>_element   the element <id>_load last drew a chart into; a different
                     element with the same id (`wire:navigate` back to a page
                     with a stable id) resets <id>_rendered.
      <id>_load      creates the chart, from inline data or from a fetch of
                     <id>_api_url, unless it already exists or the element is
                     gone. Runs at once when the document is complete, else on
                     the window `load` event, and again on `turbolinks:load`,
                     `turbo:load` and `livewire:navigated`.
      <id>_onupdate  listener of the window `charts:update` event (Livewire's
                     `dispatch()`, or a CustomEvent from plain JS). When
                     `event.detail.id` is this chart's id and the chart exists
                     it calls <id>_update(detail), so `detail.labels` (optional)
                     and `detail.datasets` replace the data. A re-run of the
                     script removes the previous listener first.
    It expects the script view to have defined `<id>_create` and `<id>_update`.

    Livewire 4 puts `<!--[if BLOCK]><![endif]-->` morph markers around every
    @if/@foreach of a view rendered inside a component, except inside a
    <script> tag of the SAME file. This partial is included inside the script
    view's tag, so it would get them, and in JavaScript `<!--` starts a line
    comment that swallows the rest of the line (a `}` after an @endif, say).
    The two PHP comments that spell a script tag below make Livewire treat the
    file as script content; they print nothing, so the output is unchanged. (Blade
    comments would not work: Blade strips them before Livewire looks at the file.)
--}}
<?php /* <script> */ ?>var {{ $chart->id }}_rendered = window.{{ $chart->id }}_rendered || false;
@if ($chart->api_url)
var {{ $chart->id }}_api_url = {!! $chart->jsonEncodeForScript($chart->api_url) !!};
@endif
function {{ $chart->id }}_unpack(data) {
    if (data && !Array.isArray(data) && Array.isArray(data.labels) && typeof data.datasets !== 'undefined') {
        return { datasets: data.datasets, labels: data.labels };
    }
    return { datasets: data, labels: null };
}
var {{ $chart->id }}_element = window.{{ $chart->id }}_element || null;
var {{ $chart->id }}_load = function () {
    var element = document.getElementById("{{ $chart->id }}");
    if (element && element !== {{ $chart->id }}_element) {
        {{ $chart->id }}_element = element;
        {{ $chart->id }}_rendered = false;
    }
    if (element && !{{ $chart->id }}_rendered) {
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

if (window.{{ $chart->id }}_onupdate) {
    window.removeEventListener("charts:update", window.{{ $chart->id }}_onupdate);
}
var {{ $chart->id }}_onupdate = function (event) {
    var detail = event.detail;
    if (detail && detail.id === "{{ $chart->id }}" && {{ $chart->id }}_rendered && document.getElementById("{{ $chart->id }}")) {
        {{ $chart->id }}_update(detail);
    }
};
<?php /* </script> */ ?>window.addEventListener("charts:update", {{ $chart->id }}_onupdate);
