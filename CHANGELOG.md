# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to
[Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [8.0.0] - Unreleased

8.0.0 is a major release. Every breaking change below, with the migration, is in [UPGRADE.md](UPGRADE.md).

### Removed

- The C3 library: `Classes\C3`, `Features\C3`, the `c3` views and `make:chart ... c3`, which now fails with the usual
  "Unknown library" message.
- The `Balping\JsonRaw\Raw` and `Balping\JsonRaw\Encoder` class aliases (`Support\compat.php`, `Support\LegacyEncoder`,
  the composer `autoload.files` entry) and the special handling of the Balping class in `Json::encode()`. Use
  `rawObject()` or `ConsoleTVs\Charts\Support\Raw`.
- The PHPStan baseline file.

### Added

- Three libraries, each with `Classes`, `Features` and `Views`, a `make:chart` name (`billboard`, `apexcharts`,
  `lightweightcharts`, case insensitive), real-library tests and docs:
  - `Billboard` (Billboard.js 4, MIT): the replacement for the removed C3. Helpers `title()`, `displayLegend()`,
    `legendPosition()`, `tooltip()`, `displayAxes()`, `label()`, `colors()`, `donut()`; dataset `color()` and `axis()`.
    UPGRADE.md has a "Migrating from C3" guide.
  - `Apexcharts` (ApexCharts 8): mixed series types, circular types (`pie`, `donut`, `radialBar`, `polarArea`). Helpers
    `title()`, `displayLegend()`, `legendPosition()`, `displayAxes()`, `label()`, `stacked()`, `horizontal()`,
    `toolbar()`, `curve()`, `colors()`; dataset `color()`. ApexCharts is dual licensed: free for individuals,
    non-profits, educators and organizations under USD 2M annual revenue, a paid commercial license otherwise.
  - `Lightweightcharts` (TradingView Lightweight Charts 5, Apache-2.0): line, area, bar, candlestick, histogram and
    baseline series with the labels as the time axis, OHLC values, and panes. Helpers `displayAxes()`, `displayGrid()`,
    `timeVisible()`, `layoutColors()`; dataset `color()`, `candleColors()`, `pane()`. TradingView requires attribution
    with a link to tradingview.com: `layout.attributionLogo` is on by default and no helper turns it off.
- `<x-charts::chart :chart="$chart" />`, a Blade component (`Components\Chart`, registered under the `charts` component
  namespace) that prints the container and the script inside a `<div wire:ignore>` wrapper and merges extra attributes.
- Livewire 4 support: `BaseChart::id(string $id)` sets a stable, validated id; `BaseChart::updatePayload()` returns
  `{id, labels, datasets}`; every script defines `function <id>_update(payload)` (shared with `<id>_refresh()`) and
  listens for the `charts:update` event on `window`, so `$this->dispatch('charts:update', ...$chart->updatePayload())`
  updates the chart without a re-render. `livewire/livewire` is a dev dependency only.
- Inertia 3 support: `BaseChart` implements `Arrayable` and `JsonSerializable`; `toArray()` returns the library, id, type,
  labels, datasets, resolved options, size and a CDN hint, and refuses Raw JavaScript with a `LogicException`.
  `docs-snippets/` has `renderChart()` (tested against the real Chart.js 4 and ECharts 6 in `tests/js`) and React 19,
  Vue 3 and Svelte 5 components. No npm or composer package is published.
- `Chartjs\Chart::horizontal()` (`indexAxis: 'y'`), replacing the `horizontalBar` type that Chart.js 3 removed.
- `tests/Feature/RealLibraryTest.php` and `tests/js`: the rendered scripts run in jsdom against the real libraries
  (`npm ci --prefix tests/js`; set `CHARTS_REQUIRE_JS=1` to fail instead of skip when Node is missing). CI runs it and
  Dependabot watches `tests/js`.

### Changed

- Every JavaScript integration targets the latest major of its library: Chart.js 4, ECharts 6, Highcharts 13, Frappe
  Charts 2 and FusionCharts 4. The class docblocks state the supported major and the CDN script; Highcharts and
  FusionCharts are commercial and need your own license. Details and before/after code are in UPGRADE.md.
- Chart.js: the default options and every helper write the Chart.js 3/4 layout (`scales.y.beginAtZero`,
  `plugins.legend`, `plugins.title`, `scales.x`/`scales.y`/`scales.r`, `datasets.bar.barPercentage`);
  `Dataset::lineTension()` writes `tension`, whose default is straight lines; `<id>_create()` destroys a chart that is
  already on the canvas. The `horizontalBar` type no longer exists in Chart.js.
- ECharts: the default theme is the ECharts 6 one; `theme('v5')` with `echarts@6/theme/v5.js` restores the old look.
  `<id>_create()` disposes an existing instance.
- Frappe Charts: the script uses `window['frappe-charts'].Chart`; `hideDots()` writes the inverted `lineOptions.showDots`.
- Highcharts and FusionCharts: the previous chart is destroyed or disposed before a new one is created.
- Every PHP file in `src/` uses `declare(strict_types=1)`, and every property, parameter and return type is native:
  typed properties (`public array $labels`, `public int|string|null $height`, ...), fluent methods return `static`,
  `container()`/`script()` return `View|static`, `formatX()` methods return `string`, `dataset()` returns
  `DatasetClass`. Constructors no longer `return` anything.
- `height()` and `width()` accept `int|string` (for example `'100%'`); strings are escaped as before.
- `DatasetClass::format(array $labels = []): array` now exists on the base dataset; library datasets all accept the
  `$labels` argument.
- `minimalist()` has one signature, `minimalist(bool $display = true)`, in every library that has it (Chart.js, ECharts,
  Highcharts): `true` hides the legend and the axes.
- `formatDatasets()`, and `formatOptions()` of Echarts, Frappe and Highcharts, no longer modify the chart or the datasets:
  they format copies, so repeated calls give identical output. Echarts and Highcharts no longer store the labels in
  `$options`, and datasets are no longer padded in place.
- Computed options are produced by the new protected `BaseChart::resolveOptions()` instead of `formatOptions()` overrides.
- `Json::encode()` relies on `Raw` registering itself while encoding; it no longer walks the value first.
- PHPStan runs at level 9 without a baseline.
- `json_encode($chart)` returns `toArray()` instead of the public properties (`BaseChart` is `JsonSerializable`).
- The `<id>_refresh()` update code of every library moved into `<id>_update(payload)`, which refresh now calls; the
  init partial registers the `charts:update` listener. Fusioncharts overrides the new protected `exportLabels()` instead
  of `formatLabels()`; the output is the same.
- The `chart.stub` used by `make:chart` has `strict_types` and a full class docblock with a usage example.
- CI also runs on pushes to the `6.x` maintenance branch; `composer.json` aliases `dev-main` to `8.x-dev`.

### Fixed

- `Echarts\Chart::title()` wrote `textStyle.fontWeight` as a boolean; it writes `'bold'` or `'normal'`.
- ECharts and Highcharts `<id>_refresh()` kept the series that were missing from the new payload.
- `Frappe\Chart::hideLine()` wrote `lineOptions.hideDots`; it now writes `lineOptions.hideLine`.
- `Echarts\Chart::export($export)` ignored its argument; `export(false)` now hides the toolbox.
- `Chartjs\Dataset::label()` had no effect because `format()` overwrote it with the dataset name; an explicit label now wins.
- `Fusioncharts\Chart::formatLabels()` did not use the script safe JSON flags; it now escapes `<`, `>`, `&` and quotes.
- `Fusioncharts\Dataset::formatValues()` raised an undefined key error when pie values outnumbered the labels; the label is
  `null` there, as in the other libraries.
- `BaseChart::script($view)` threw "no datasets" when used as a setter; it only validates when rendering.
- `container('')` and `script('')` rendered instead of setting the view; only `null` renders.
- `formatType()` crashed with no chart type and no datasets; it throws a `LogicException` with a clear message.
- `options()` crashed on a non string `plugins` value and looked at `plugins` before converting a Collection.

## [6.11.0] - 2026-11-29

### Added

- `BaseChart::apiWithLabels()` returns `{"labels": [...], "datasets": ...}`. `<id>_refresh(url)` and the initial API
  fetch accept it in addition to the existing payloads (`api()` is unchanged) and also update the labels for Chart.js,
  Highcharts, Echarts, Frappe and Fusioncharts. C3 accepts the shape but ignores the labels.
- `Chartjs\Chart::legendPosition()` (Chart.js v2 `legend.position`). Dataset colors already exist as `color()` and
  `backgroundColor()` on the Chart.js dataset.
- Charts also load on `turbo:load` (Hotwire Turbo) and `livewire:navigated` (Livewire 3), besides `turbolinks:load`.
- A new global `<id>_unpack(data)` function, used to read both API payload shapes.

### Fixed

- Charts whose script runs after the window `load` event (injected by Livewire, AJAX or Turbo) were never rendered; they
  now render immediately when `document.readyState` is `complete`.
- Executing a chart script twice (Turbo, Livewire morphing) no longer throws `Identifier '<id>_rendered' has already been
  declared`: `<id>_rendered`, `<id>_api_url`, `<id>_load` and `<id>_refresh` are declared with `var`.
- String `height`/`width` values are escaped (css, js and html contexts) instead of being printed verbatim. Integers and
  values such as `100%` render exactly as before.

### Changed

- The top-level JS declarations above are now `var`, so they are also properties of `window`. The names are unchanged.
- `formatPlugins()` documents that it strips every `"` (plugins are JS identifiers). Behavior is unchanged.
- Removed a dead commented-out block (Laravel < 5.4) from `BaseChart::formatDatasets()`.
- Documented every class, method and property with examples; added per-folder guides; CI now enforces documentation.

### Deprecated

- C3 support is dropped in 8.0.0: `Classes\C3\*` and `Features\C3\*` are marked `@deprecated` (no runtime warning).
- `Balping\JsonRaw\*` aliases are removed in 8.0.0 (already deprecated).

## [6.10.0] - 2026-11-29

### Removed

- The `balping/json-raw-encoder` dependency. It is archived and licensed GPL-3.0-only, which is incompatible with this
  package's MIT license. Replaced by an independent, clean-room implementation.

### Added

- `ConsoleTVs\Charts\Support\Raw` and `ConsoleTVs\Charts\Support\Json::encode()`. `rawObject()` now returns a
  `Support\Raw`.

### Deprecated

- `Balping\JsonRaw\Raw` and `Balping\JsonRaw\Encoder` are kept as aliases of the new classes (only registered when the
  real package is not installed) so existing code keeps working. They will be removed in 8.0.0. `Balping\JsonRaw\Replacer`
  is not provided. Apps that install balping themselves and type-hint `\Balping\JsonRaw\Raw` on the return value of
  `rawObject()` will no longer match, since it now returns `Support\Raw`.

### Fixed

- `Raw` values inside a `Collection` (or any `JsonSerializable`) are now emitted raw instead of as a placeholder-like string.

## [6.9.1] - 2026-11-29

### Security

- Values printed inside the chart `<script>` are now JSON encoded safely: `api_url`, the Chart.js and Fusioncharts `type`,
  the Echarts `theme`, the Fusioncharts `keepType` and `comboType`, and the Frappe special datasets can no longer break out
  of their JavaScript string or close the script tag. New helper `BaseChart::jsonEncodeForScript()`.
- Labels, dataset names, values and options are encoded with `JSON_HEX_TAG`, `JSON_HEX_APOS`, `JSON_HEX_QUOT` and
  `JSON_HEX_AMP`, so text such as `</script>` or `<!--` cannot terminate the script. `rawObject()` values are still emitted
  verbatim, as intended for callbacks.
- `displayScriptAttributes()` HTML-escapes attribute names and values.

### Fixed

- `make:chart`: the library argument and `charts.default_library` are matched case-insensitively against the available
  libraries (fixes `ChartJS` vs `Chartjs`, issue #17); an unknown library fails with a clear message and a non-zero exit
  code; an existing chart no longer prints "Chart created!" and exits with a failure code. Laravel 5.4 fallbacks removed.
- Fusioncharts: the `type` is now a quoted JavaScript string (it used to raise a `ReferenceError`).
- C3: `formatDatasets()` no longer crashes without datasets (API mode) and supports `rawObject()` values.
- Highcharts and Echarts: pie datasets with more values than labels no longer raise an undefined index error.
- Frappe: `formatOptions()` no longer removes `color` from the dataset options, is safe to call repeatedly, and the default
  colors wrap around after nine datasets.
- `DatasetClass::options()` accepts a `Collection` for both merge and overwrite.
- `formatContainerOptions()`: `100%px` is now `100%`, and the default (html) type honors `maxIfNull`.
- Chart.js: removed the unused global `ctvChart` variable.
- Fusioncharts: removed a duplicate `hoverfillcolor` default option.
- Corrected the return type docblocks of `container()` and `script()`.

### Changed

- **Version requirements:** PHP `^8.2` and Laravel (`illuminate/support`, `illuminate/console`) `^11.0|^12.0|^13.0`.
  Applications on older PHP or Laravel versions should stay on 6.9.0.
- The views can be published with the `charts_views` tag.
- Rendered output changes only in spelling: the Echarts theme and the Chart.js type are double quoted, and characters such as
  `<`, `>`, `&`, `'` and `"` inside labels, names and options are written as `\uXXXX` escapes.
- Added `SECURITY.md` and this changelog.
