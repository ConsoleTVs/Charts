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

Libraries: `C3`, `Chartjs`, `Echarts`, `Frappe`, `Fusioncharts`, `Highcharts`. Users subclass `<Lib>\Chart`
(`make:chart` stub: `src/Commands/stubs/chart.stub`).

## The `$dataset` class property pattern

`BaseChart::$dataset` (protected, `BaseChart.php:31`) holds the dataset class name, default `DatasetClass::class`. Each
`<Lib>\Chart` redeclares it as `public $dataset = Dataset::class;`. `BaseChart::dataset($name, $type, $data)` does
`new $this->dataset(...)`, appends it to `$datasets` and RETURNS THE DATASET (not the chart), so
`$chart->dataset(...)->color('#f00')` works via the Dataset's feature trait.

## Constructors

Each `<Lib>\Chart::__construct()`: `parent::__construct()` (random 25 letter `$id`), then
`$this->container = 'charts::<lib>.container'`, `$this->script = 'charts::<lib>.script'`, then `$this->options([...defaults])`
(Chartjs, Echarts, Frappe, Fusioncharts, Highcharts; C3 has none). `Chartjs\Dataset` seeds `borderWidth => 2`.

## `format*()` per library

`BaseChart::formatDatasets()` (`BaseChart.php:392`): for each dataset `matchValues(count($labels))` (pads with `0`), then
`Dataset::format($labels)`, JSON-encoded by `ConsoleTVs\Charts\Support\Json::encode()`.

| Lib | Dataset::format() | Overrides on Chart |
| --- | --- | --- |
| Chartjs | `options + data,label,type` | none (options use the Chart.js v2 schema) |
| C3 | `[name, ...values]` | `formatDatasets()` returns `{columns,type,types}` via `json_encode` |
| Echarts | `options + data,name,type(lowercase)`; `pie` becomes `{name,value}` | `formatOptions()` injects `xAxis.data` from labels |
| Frappe | `options + values,name,chartType` | `formatOptions()` builds `colors` from `default_colors`/dataset `color` |
| Fusioncharts | `options + data,seriesName,renderAs`; `pie2d`/`doughnut2d` get label/value/color | `formatLabels()` returns `[{label}]` |
| Highcharts | `options + data,name,type`; `pie` becomes `{name,y,color}` | `formatOptions()` injects `xAxis.categories` |

## Options merging

`BaseChart::options($options, $overwrite = false)` (`BaseChart.php:186`): default is
`array_replace_recursive($this->options, $options)`; `true` replaces everything. List items merge by index, so
`['a','b']` merged with `['x']` gives `['x','b']`. A `plugins` key is wrapped into a whitespace-collapsed `Raw`.
`plugins()` (`BaseChart.php:212`) defaults to OVERWRITE, the opposite of `options()`. `DatasetClass::options()` uses the same
merge and also accepts a `Collection`. `reset()` clears chart options.
Feature traits are thin wrappers: `return $this->options(['legend' => ['display' => $legend]]);`.

## `Raw` values

`rawObject(string)` returns `ConsoleTVs\Charts\Support\Raw`; `Support\Json::encode($value, $flags, $depth)` emits it verbatim, so
it is how callbacks get into options: `$chart->options(['onClick' => $chart->rawObject('function (e) { ... }')])`.
A `Raw` serializes to a unique placeholder (`__charts_raw_<hex>`) that `Json::encode()` replaces after `json_encode()`; a plain
`json_encode()` prints the placeholder, so always use `Json::encode()`. It is found inside arrays, Collections,
`JsonSerializable` objects and plain objects. `Json::encode()` returns `''` on `json_encode()` failure (as the old encoder did)
unless `JSON_THROW_ON_ERROR` is passed. `src/Support/compat.php` (composer `autoload.files`) aliases `Balping\JsonRaw\Raw`
and `Encoder` for old apps, only if the real package is absent. They are deprecated and go in 8.0.0. `Replacer` is unsupported.

## API / AJAX mode

`load($url)` sets `$api_url`. `script()` then no longer requires datasets, and `charts::init` fetches `<id>_api_url`
and calls `<id>_create(json)` instead of inlining data. The endpoint returns `$chart->api()` (= `formatDatasets()`) or `$chart->apiWithLabels()`, i.e.
`{"labels": [...], "datasets": ...}`. `<id>_unpack(data)` (in `charts::init`) treats a non-array object with an array
`labels` and a `datasets` key as the new shape and anything else as the old one, so old payloads (arrays, C3's `columns`
object) behave as before. Refresh updates labels per library: Chart.js `data.labels`, Highcharts `xAxis[0].setCategories`,
Echarts `xAxis.data`, Frappe `update({labels})`, Fusioncharts `categories`; C3 is unsupported. `<id>_create(data, labels?)`
takes the optional second argument on the same libraries.
Each script view also defines `<id>_refresh(url?)` only when `$api_url` is set.

## Views

`ChartsServiceProvider::boot()` calls `loadViewsFrom(__DIR__.'/Views', 'charts')`. Names: `charts::<lib>.container`,
`charts::<lib>.script`, plus shared `charts::init` and `charts::loader`. `container()`/`script()` with no argument return
`View::make($this->container|script, ['chart' => $this])`; with a string they SET the view name (fluent). Apps override views
via `resources/views/vendor/charts` (publish tag: `charts_views`).

## JS globals contract

`window.<id>`, `<id>_create`, `<id>_load`, `<id>_rendered`, `<id>_api_url`, `<id>_refresh`, elements `<id>` and
`<id>_loader`, plus `<id>_unpack`. User code depends on these names; never change them. Declarations are `var` so the
script can run twice; `<id>_load` runs at once if `document.readyState === 'complete'`, else on `window` `load`, and on
`turbolinks:load`, `turbo:load`, `livewire:navigated`.

## Script safety

Every PHP value printed inside a `<script>` goes through `BaseChart::jsonEncodeForScript()` (views) or the
`formatDatasets()/formatLabels()/formatOptions()/formatPlugins()` methods, which all encode with `SCRIPT_JSON_FLAGS`
(`JSON_HEX_TAG|APOS|QUOT|AMP`) so `</script>` or `<!--` in a label cannot break out. `Raw` values stay verbatim by design, so
never put untrusted input in `rawObject()` or `new Raw()`. `displayScriptAttributes()` returns HTML-escaped attributes. New views must use
`{!! $chart->jsonEncodeForScript($value) !!}` for any value they interpolate into JS, never `'{{ $x }}'` or `"{!! $x !!}"`.

## Known quirks (pinned by tests, not fixed)

Chartjs defaults use the v2 schema (`xAxes`/`yAxes`); `formatPlugins()` strips every `"` from its output on purpose (plugin entries are JS identifiers, never untrusted); the container
`css`/`js` size output interpolates `height`/`width` unescaped (they are typed `int` by their setters).
