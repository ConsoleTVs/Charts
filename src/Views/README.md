# Charts Views

The Blade views that turn a chart object into HTML and JavaScript. They are loaded under the `charts::` namespace.

## Layout

| View | Role |
| --- | --- |
| `<lib>/container.blade.php` | The element the chart is drawn in (`<canvas>` for Chart.js, `<div>` for the rest), then the loader. |
| `<lib>/script.blade.php` | The `<script>` block: `<id>_create`, `<id>_update`, optional `<id>_refresh`, then the shared bootstrap. |
| `loader.blade.php` | The spinner (`<id>_loader`), included by every container. |
| `init.blade.php` | Shared bootstrap included at the end of every script: data loading, API fetch, re-render events, the `charts:update` listener. |
| `livewire.blade.php` | A script with a Livewire 4 `morph.added` hook that runs the scripts of charts inserted by a later response; once per page. |
| `components/chart.blade.php` | The `<x-charts::chart>` component: a `<div wire:ignore data-charts>` wrapper around the container and the script (and `livewire`). |

Libraries: `apexcharts`, `billboard`, `chartjs`, `echarts`, `frappe`, `fusioncharts`, `highcharts`, `lightweightcharts`.

## Core concepts

- Every view receives one variable: `$chart`, the chart object. Views only call its public API (`$chart->id`,
  `formatOptions()`, `formatLabels()`, `jsonEncodeForScript()`, ...).
- Every JavaScript identifier is prefixed with the chart id, so charts on the same page do not collide.
- **JS globals** (public contract, `var` declarations so they are also `window` properties): `window.<id>` (the
  chart instance), `<id>_create`, `<id>_update`, `<id>_load`, `<id>_onupdate`, `<id>_element`, `<id>_rendered`, `<id>_api_url`
  and `<id>_unpack`, plus `<id>_refresh(url?)` in API mode. Element ids: `<id>` and `<id>_loader`.
- `<id>_update({labels?, datasets})` is the only library specific update code: `<id>_refresh()` fetches and calls it,
  and the `window` `charts:update` listener (`<id>_onupdate`, in `init.blade.php`) calls it when `event.detail.id`
  is the chart id. Livewire's `dispatch()` emits exactly such an event on `window`, so no Livewire JavaScript API is used.
- The rendered flag and the load handlers make the script safe to execute twice (Turbo, Livewire) and to run
  before or after the window `load` event.
- `init.blade.php` is included inside the script tag of each script view, so it starts with `<?php /* <script> */ ?>` and has
  `<?php /* </script> */ ?>` before its last line. They print nothing but stop Livewire 4 from adding its HTML comment morph
  markers to the JavaScript. Do not remove them.
- Escaping: `{{ }}` for ids, `{!! !!}` only for fragments the chart object already made safe.

## Typical usage

```blade
{!! $chart->container() !!}
<script src="https://cdn.jsdelivr.net/npm/chart.js@2"></script>
{!! $chart->script() !!}
```

To customize a view, publish it and edit the copy (it takes precedence over the package view):

```bash
php artisan vendor:publish --tag=charts_views   # resources/views/vendor/charts
```

Or point one chart at your own view: `$chart->script('my-charts.script')`.

## Caveats

- Rendered output is pinned byte for byte by the snapshots in `tests/__snapshots__/render`. Even whitespace
  changes show up there.
- View names, JS global names and the shape of the output are public API: apps publish and override these views.
- The JavaScript libraries are not bundled; load them before the chart script.
- Blade `{{-- --}}` comments at the top of a view are removed at compile time and, as long as a newline follows,
  do not alter the output.

## Related

`src/Classes/BaseChart.php` (the `format*()` methods the views call), `src/ChartsServiceProvider.php`.
