---
name: charts-architecture
description: Explains how consoletvs/charts is structured and how a chart goes from PHP to rendered HTML/JS. Use before changing anything in src/, when debugging rendered output, or when you need to know where an option, dataset format or JS global comes from.
---

# charts-architecture

The package turns a PHP chart object into two Blade-rendered strings: a container element and a `<script>`. The JS chart
libraries are loaded by the host app, not by this package.

## Class hierarchy

```
BaseChart (src/Classes/BaseChart.php)
  └─ <Lib>\Chart (src/Classes/<Lib>/Chart.php)  uses  Features\<Lib>\Chart (trait, src/Features/<Lib>/Chart.php)
DatasetClass (src/Classes/DatasetClass.php)
  └─ <Lib>\Dataset (src/Classes/<Lib>/Dataset.php)  uses  Features\<Lib>\Dataset (trait)
```

Libraries: `Apexcharts`, `Billboard`, `Chartjs`, `Echarts`, `Frappe`, `Fusioncharts`, `Highcharts`, `Lightweightcharts`. Users subclass `<Lib>\Chart`
(`make:chart` stub: `src/Commands/stubs/chart.stub`).

## The `$dataset` class property pattern

`BaseChart::$dataset` (protected `string`) holds the dataset class name, default `DatasetClass::class`. Each
`<Lib>\Chart` redeclares it as `public string $dataset = Dataset::class;`. `BaseChart::dataset($name, $type, $data)` does
`new $this->dataset(...)`, appends it to `$datasets` and RETURNS THE DATASET (not the chart), so
`$chart->dataset(...)->color('#f00')` works via the Dataset's feature trait.

## Constructors

Each `<Lib>\Chart::__construct()`: `parent::__construct()` (random 25 letter `$id`), then
`$this->container = 'charts::<lib>.container'`, `$this->script = 'charts::<lib>.script'`, then `$this->options([...defaults])`
(no `return`; constructors return nothing). `Chartjs\Dataset` seeds `borderWidth => 2`.

## `format*()` per library

`BaseChart::formatDatasets()`: for each dataset a COPY gets `matchValues(count($labels))` (pads with `0`), then
`Dataset::format($labels)`, JSON-encoded by `ConsoleTVs\Charts\Support\Json::encode()`.

| Lib | Dataset::format() | Overrides on Chart |
| --- | --- | --- |
| Chartjs | `options + data,label,type` (an explicit `label` option beats the dataset name) | none (options use the Chart.js v2 schema) |
| Echarts | `options + data,name,type(lowercase)`; `pie` becomes `{name,value}` | `resolveOptions()` adds `xAxis.data` from labels (on a copy) |
| Frappe | `options + values,name,chartType` | `resolveOptions()` builds `colors` from `default_colors`/dataset `color` |
| Fusioncharts | `options + data,seriesName,renderAs`; `pie2d`/`doughnut2d` get label/value/color | `formatLabels()` returns `[{label}]` |
| Highcharts | `options + data,name,type`; `pie` becomes `{name,y,color}` | `resolveOptions()` adds `xAxis.categories` (on a copy) |
| Billboard | `options + columns,type`; `pie`/`donut`/`gauge`/`polar` give one `[label, value]` column per slice; the script builds `data.columns/types/colors/axes` with `<id>_data()` | `resolveOptions()` adds `axis.x.categories` (on a copy) |
| Apexcharts | `options + data,name,type` (type kept as given, `radialBar`); circular types use only the first dataset's plain list | `resolveOptions()` adds `chart.type` (explicit, circular first dataset, else `line`) and `labels` (circular) or `xaxis.categories` |
| Lightweightcharts | `{type,name,options,data[,pane]}` with `data` points `{time: label, value}` or OHLC (`[o,h,l,c]` or keyed arrays); `null` is a whitespace point | none; options keep `layout.attributionLogo` true (TradingView license) |

## Options merging

`BaseChart::options($options, $overwrite = false)`: default is
`array_replace_recursive($this->options, $options)`; `true` replaces everything. List items merge by index, so
`['a','b']` merged with `['x']` gives `['x','b']`. A string `plugins` key is wrapped into a whitespace-collapsed `Raw` (other values are stored as given).
`plugins()` defaults to OVERWRITE, the opposite of `options()`. `DatasetClass::options()` uses the same
merge and also accepts a `Collection`. `reset()` clears chart options.
Feature traits are thin wrappers: `return $this->options(['legend' => ['display' => $legend]]);`.

## `Raw` values

`rawObject(string)` returns `ConsoleTVs\Charts\Support\Raw`; `Support\Json::encode($value, $flags, $depth)` emits it verbatim, so
it is how callbacks get into options: `$chart->options(['onClick' => $chart->rawObject('function (e) { ... }')])`.
A `Raw` serializes to a unique placeholder (`__charts_raw_<hex>`) that `Json::encode()` replaces after `json_encode()`; a plain
`json_encode()` prints the placeholder, so always use `Json::encode()`. Each `Raw` registers itself
while `json_encode()` serializes it. `Json::encode()` returns `''` on `json_encode()` failure unless `JSON_THROW_ON_ERROR`
is passed. The `Balping\JsonRaw\*` aliases were removed in 8.0.0.

## API / AJAX mode

`load($url)` sets `$api_url`. rendering `script()` then no longer requires datasets (the check only runs when rendering, never when setting a view name), and `charts::init` fetches `<id>_api_url`
and calls `<id>_create(json)` instead of inlining data. The endpoint returns `$chart->api()` (= `formatDatasets()`) or `$chart->apiWithLabels()`, i.e.
`{"labels": [...], "datasets": ...}`. `<id>_unpack(data)` (in `charts::init`) treats a non-array object with an array
`labels` and a `datasets` key as the new shape and anything else as the old one, so old payloads (plain arrays) behave as before. Refresh updates labels per library: Chart.js `data.labels`, Highcharts `xAxis[0].setCategories`,
Echarts `xAxis.data`, Frappe `update({labels})`, Fusioncharts `categories`, Billboard `load({categories})`, Apexcharts `updateOptions({xaxis: {categories}})` (or `labels` for circular types). Lightweight Charts has no label argument: the labels are the `time` of each point inside the datasets already. `<id>_create(data, labels?)`
takes the optional second argument on the same libraries.
Each script view also defines `<id>_update(payload)` (always; `payload = {labels?, datasets}`, the single library specific update, also used by the window `charts:update` listener in `init.blade.php`) and `<id>_refresh(url?)` only when `$api_url` is set, which fetches and calls `<id>_update(<id>_unpack(data))`.

`BaseChart` also exposes plain data: `toArray()`/`jsonSerialize()` (library, type, id, labels, datasets, options, height, width, cdn; throws `LogicException` on Raw) and `updatePayload()` (`{id, labels, datasets}`); `id($id)` sets a validated stable id. `<x-charts::chart>` (`src/Components/Chart.php`) wraps container and script in `<div wire:ignore>`.

## Views

`ChartsServiceProvider::boot()` calls `loadViewsFrom(__DIR__.'/Views', 'charts')`. Names: `charts::<lib>.container`,
`charts::<lib>.script`, plus shared `charts::init` and `charts::loader`. `container()`/`script()` with no argument return
`View::make($this->container|script, ['chart' => $this])`; with a string they SET the view name (fluent). Apps override views
via `resources/views/vendor/charts` (publish tag: `charts_views`).

## JS globals contract

`window.<id>`, `<id>_create`, `<id>_update`, `<id>_load`, `<id>_onupdate`, `<id>_element`, `<id>_rendered`, `<id>_api_url`, `<id>_refresh`, elements `<id>` and
`<id>_loader`, plus `<id>_unpack`. User code depends on these names; never change them. Declarations are `var` so the
script can run twice; `<id>_load` runs at once if `document.readyState === 'complete'`, else on `window` `load`, and on
`turbolinks:load`, `turbo:load`, `livewire:navigated`.

`<id>_load` also compares `document.getElementById(id)` with `<id>_element` and resets `<id>_rendered` when the element
is a different one (stable id + `wire:navigate`/Turbo back to the page), so a second script run on the SAME element
never draws twice.

Livewire 4 compiles `@if`/`@foreach` of any view rendered inside a component with `<!--[if BLOCK]><![endif]-->` markers, except
inside a `<script>` tag of the same file. `init.blade.php` is included INSIDE the script view's tag, so it starts with
`<?php /* <script> */ ?>` and has `<?php /* </script> */ ?>` before its last line (Blade comments do not work, Blade strips
them first). Never remove them and never put `<!--` in script output: in JavaScript it is a line comment. Charts that a
Livewire morph inserts later get their script run by `charts::livewire` (a `morph.added` hook, included by the component
view; the provider also injects it into full-page responses with Livewire components, `Support\LivewireHookInjector`, config
`charts.livewire.inject`); the component wrapper carries `data-charts` for it.

## Script safety

Every PHP value printed inside a `<script>` goes through `BaseChart::jsonEncodeForScript()` (views) or the
`formatDatasets()/formatLabels()/formatOptions()/formatPlugins()` methods, which all encode with `SCRIPT_JSON_FLAGS`
(`JSON_HEX_TAG|APOS|QUOT|AMP`) so `</script>` or `<!--` in a label cannot break out. `Raw` values stay verbatim by design, so
never put untrusted input in `rawObject()` or `new Raw()`. `displayScriptAttributes()` returns HTML-escaped attributes. New views must use
`{!! $chart->jsonEncodeForScript($value) !!}` for any value they interpolate into JS, never `'{{ $x }}'` or `"{!! $x !!}"`.

## Known quirks (pinned by tests, not fixed)

Chartjs defaults use the v2 schema (`xAxes`/`yAxes`); `formatPlugins()` strips every `"` from its output on purpose (plugin entries are JS identifiers, never untrusted); the container
`css`/`js` size output interpolates `height`/`width` unescaped (they are typed `int` by their setters).
