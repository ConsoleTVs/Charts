---
title: Rendering charts
description: Render a Charts 6.x chart in Blade with container() and script(), load the JavaScript library, use the chart variable and run with Turbo and Livewire.
sidebar:
  order: 5
---

## Pass the chart to the view

```php
return view('dashboard', ['chart' => $chart]);
```

## Load the JavaScript library

The chart script needs its library to exist already. Load it before the chart, with a CDN tag or your bundler. The tag of
every library is on its [library page](/v6/libraries/overview/).

## Render the container and the script

```blade
{!! $chart->container() !!}   {{-- the <canvas> or <div> plus the loading spinner --}}
{!! $chart->script() !!}      {{-- the <script> that creates the chart --}}
```

Both are unescaped on purpose (`{!! !!}`): they print HTML and JavaScript that the package has already escaped. `script()`
throws an exception when the chart has no datasets and no `load()` URL. Place `script()` after the library tag and outside
any element that a JavaScript framework such as Vue controls.

## Script attributes (CSP nonce)

```php
$chart->setScriptAttribute('nonce', $nonce);
```

## The JavaScript chart variable

The chart instance is `window.<id>`, where `<id>` is `$chart->id` (25 random lowercase letters, new for every object).
Use it to call the native API after the chart rendered:

```blade
<script>
  window.{{ $chart->id }}.options.legend.display = false;
  window.{{ $chart->id }}.update();
</script>
```

(The option names above are Chart.js 2 names, as in 6.x.)

## Turbo and Livewire

The script draws the chart immediately when the document is already complete (a script injected later), and again on
`turbolinks:load`, `turbo:load` and `livewire:navigated`. Executing a script twice does not throw, because the globals
are declared with `var`. The globals are `<id>_rendered`, `<id>_api_url`, `<id>_load`, `<id>_unpack` and
`<id>_refresh`. Live updates, `id()` and the Blade component are 8.x features.
