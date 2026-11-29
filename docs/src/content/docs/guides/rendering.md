---
title: Rendering charts
description: Render a chart in Blade with the x-charts::chart component or container() and script(), load the JavaScript library, set a CSP nonce and use custom views.
sidebar:
  order: 5
---

## Pass the chart to the view

```php
return view('dashboard', ['chart' => $chart]);
```

## Load the JavaScript library

The chart script needs its library to exist already. Load it before the chart, with a CDN script tag or your bundler
(then expose it as the global the library documents). The tag for every library is on its [library page](/libraries/overview/).

```blade
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
```

## The Blade component

```blade
<x-charts::chart :chart="$chart" class="rounded border p-4" />
```

The tag prints the container and the script inside a `<div wire:ignore data-charts>` wrapper. Every other attribute
(`class`, `style`, `id`, `data-*`) goes to that wrapper, not to the chart element. `wire:ignore` is ignored by browsers
without Livewire and keeps Livewire's DOM morph away from the chart with it, so the component is the right default.
There is no `@chart` directive on purpose: the tag is already one line.

## `container()` and `script()`

The two calls the component wraps still work and are unchanged:

```blade
{!! $chart->container() !!}   {{-- the <canvas> or <div> plus the loading spinner --}}
{!! $chart->script() !!}      {{-- the <script> that creates the chart --}}
```

Both are unescaped on purpose (`{!! !!}`): they print HTML and JavaScript that the package has already escaped.
`script()` throws an exception when the chart has no datasets and no `load()` URL.

Place `script()` after the library tag and outside any element a JavaScript framework such as Vue controls: a framework
that compiles the template would not run an inline `<script>`.

## Script attributes (CSP nonce)

```php
$chart->setScriptAttribute('nonce', $nonce);
```

Names and values are escaped when printed, so they may come from untrusted input.

## Custom views

`container()` and `script()` with a view name set the view the chart renders with:

```php
$chart->container('charts.my-container')->script('charts.my-script');
```

To change a library's own views, publish them with `php artisan vendor:publish --tag=charts_views` (they land in
`resources/views/vendor/charts`). Keep the contract described in the [upgrade guide](/upgrading/6x-to-8/#published-views)
when you do.

## The JavaScript chart variable

The chart instance is `window.<id>`, where `<id>` is the chart id (`$chart->id`). Use it to call the native library API
after the chart rendered. See [JavaScript API](/guides/javascript-api/) for every global the script defines.

```blade
<script>
  window.{{ $chart->id }}.options.plugins.legend.display = false;
  window.{{ $chart->id }}.update();
</script>
```

## Turbo, Livewire and view transitions

Chart scripts can run twice (a Turbo visit, a Livewire re-render) and draw again when the page returns, so they are
written to be re-run safely. Integration notes: [Livewire](/integrations/livewire/), [Turbo](/integrations/turbo/) and
[View Transitions](/integrations/view-transitions/).
