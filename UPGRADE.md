# Upgrading from 6.x to 8.0

This guide lists every breaking change between 6.x and 8.0.0, with the change you need to make. It is a work in
progress: later 8.0 changes (new library versions, Laravel and PHP requirements, new libraries) are added to it by the
pull requests that make them.

## There is no version 7

The version number 7 is skipped on purpose. An old, pulled "Chartisan" 7 release still has `^7` constraints in the wild,
and reusing the number could install the wrong package. Go from `^6.0` straight to `^8.0`.

The 6.x line stays available as the `6.x` branch and receives security and bug fixes only.

## Quick checklist

1. Remove C3 charts (see below) and any use of `Balping\JsonRaw`.
2. Add native types to any class of yours that extends a package class and redeclares one of its properties or methods.
3. Check calls to `minimalist()`, `Chartjs\Dataset::label()`, `Frappe\Chart::hideLine()` and `Echarts\Chart::export()`.
4. Run your test suite and your static analysis.

## Removed

### C3

The C3 library is gone: the `ConsoleTVs\Charts\Classes\C3` and `ConsoleTVs\Charts\Features\C3` namespaces, the
`charts::c3.*` views and `php artisan make:chart Name c3` (it now fails with `Unknown library "c3"`, like any other
unknown name). If `config/charts.php` has `'default_library' => 'C3'`, change it.

C3 is no longer maintained upstream. Billboard.js, which is a fork of C3 with the same style of API, is coming in 8.0
as a new library; until it ships, move C3 charts to Chart.js, ECharts or Highcharts.

### `Balping\JsonRaw` aliases

6.x defined `Balping\JsonRaw\Raw` and `Balping\JsonRaw\Encoder` as aliases for the package's own classes, for apps
written against the old `balping/json-raw-encoder`. They are gone, together with the composer `autoload.files` entry.

```php
// Before
$options = ['onClick' => new \Balping\JsonRaw\Raw('function () { go(); }')];
$json = \Balping\JsonRaw\Encoder::encode($options);

// After
$options = ['onClick' => $chart->rawObject('function () { go(); }')];   // or new \ConsoleTVs\Charts\Support\Raw(...)
$json = \ConsoleTVs\Charts\Support\Json::encode($options);
```

A Balping `Raw` object is no longer recognized by `Json::encode()`. If your app really installs
`balping/json-raw-encoder` itself, its `Raw` objects will print as placeholder strings in chart options: switch them to
`rawObject()`.

## Typing

Every file in `src/` now has `declare(strict_types=1)` and native types. In practice:

- **Properties are typed.** `BaseChart::$labels`, `$datasets`, `$options`, `$plugins`, `$pluginsViews`, `$scriptAttributes`
  are `array`; `$id`, `$container`, `$script`, `$type`, `$api_url`, `$loaderColor` are `string`; `$loader` is `bool`;
  `$height` and `$width` are `int|string|null`. `DatasetClass::$name`, `$type`, `$undefinedColor` are `string`,
  `$values` and `$options` are `array`. The library properties (`$dataset`, `Echarts\Chart::$theme`, `Frappe\Chart::$default_colors`
  and `$special_datasets`, `Fusioncharts\Chart::$keepType` and `$comboType`, every dataset's `$specialDatasets`) are typed
  too. A subclass that redeclares one of them must use the same type, or PHP raises a fatal error:

  ```php
  class SalesChart extends \ConsoleTVs\Charts\Classes\Frappe\Chart
  {
      public $default_colors = ['#111111'];          // before: fatal error in 8.0
      public array $default_colors = ['#111111'];    // after
  }
  ```

- **Strict types apply to the package's own code.** Calls from your files are governed by your own `strict_types`
  declaration, but values assigned to typed properties from a strict file are type-checked
  (`$chart->height = '400'` is fine, `$chart->loader = 1` is a `TypeError` in strict files).
- **Return types.** Fluent methods (`labels()`, `options()`, `plugins()`, `type()`, `height()`, `width()`, `load()`,
  `loader()`, `loaderColor()`, `reset()`, `setScriptAttribute()`, every feature helper such as `title()`) return `static`.
  `container()` and `script()` return `\Illuminate\Contracts\View\View|static`. `dataset()` returns `DatasetClass`.
  `formatType()`, `formatLabels()`, `formatOptions()`, `formatPlugins()`, `formatDatasets()`, `formatContainerOptions()`
  and `api()` return `string`. `Dataset::format()` returns `array`.
  If you override any of these, add the same return type to your override.
- **Parameter types.** `labels()`, `options()`, `plugins()`, `dataset()` and the dataset `values()` accept
  `array|Collection`. Dataset `color()` / `backgroundColor()` accept `string|array|Collection`. `Chartjs\Dataset::label()`
  accepts `string`.
- **Constructors return nothing.** The library chart constructors used to end with `return $this->options([...])`; that
  value was always ignored by PHP, and it is gone. Subclasses that copied the pattern still work.
- **`DatasetClass::format(array $labels = []): array` now exists** on the base class (it did not before). A custom
  dataset class that defines `format()` must be compatible with it, for example `format(array $labels = []): array`.
  Library datasets that did not take labels (`Chartjs`, `Frappe`) now accept and ignore the argument.
- **`height()` and `width()` accept `int|string`**, for example `$chart->height('100%')` or `->width('50vh')`.
  Strings are escaped for the place they are printed in, exactly as in 6.11.
- **`minimalist()`**: see below.
- **Unused `$router` parameter** of `ChartsServiceProvider::boot()` is unchanged; it is still accepted.

## Behavior changes (bug fixes)

These fixes change what existing code produces. Check whether you relied on the old behavior.

### `minimalist(bool $display = true)` means the same everywhere

Chart.js, ECharts and Highcharts now share one signature, and `true` hides the legend and the axes in all of them.

| Library | 6.x | 8.0 |
| --- | --- | --- |
| Chart.js | `minimalist(bool $display)`, `true` hides, required argument | `minimalist(bool $display = true)` |
| ECharts | `minimalist(bool $minimalist = true)`, `true` hides | same behavior; the parameter is named `$display` |
| Highcharts | `minimalist(bool $display = false)`, `true` hides, so a bare `minimalist()` did nothing | `minimalist(bool $display = true)`: a bare `minimalist()` now hides |

If you called a bare `$chart->minimalist()` on a Highcharts chart, it now hides the legend and axes. Pass `false` to keep
them visible. Callers that pass named arguments must use `display:`.

### `Chartjs\Dataset::label()` takes precedence over the dataset name

`dataset('Users', ...)->label('Active users')` used to print `Users`: `format()` overwrote the `label` option with the
name. Now an explicit `label` option (from `label()` or `options(['label' => ...])`) wins, and the name from `dataset()`
is only the fallback. If you called `label()` without effect and your legend now shows a different text, remove the call.

### `Frappe\Chart::hideLine()` writes `hideLine`

It used to write `lineOptions.hideDots`, so it behaved exactly like `hideDots()`. It now writes `lineOptions.hideLine`.
Code that used `hideLine(true)` to hide the dots should call `hideDots(true)`.

### `Echarts\Chart::export($export)` honors its argument

`export(false)` used to enable the toolbox anyway. It now hides it (`toolbox.show = false`). `export()` and `export(true)`
are unchanged.

### `Fusioncharts\Chart::formatLabels()` escapes script-sensitive characters

It now uses `Json::encode()` with the same flags as every other library, so `<`, `>`, `&` and quotes are written as
`\uXXXX` escapes (the decoded value in the browser is identical). Output that contained those characters, and no other
output, differs.

### `Fusioncharts\Dataset` with more values than labels

A pie value without a label no longer raises an "Undefined array key" error; its label is `null`, as in Echarts and
Highcharts.

### `script()` and `container()` as setters

- `$chart->script('my::view')` no longer throws "No datasets provided" on a chart without datasets; the check runs
  only when the script is rendered (`$chart->script()`).
- `container('')` and `script('')` used to render the current view; they now store the empty name (and rendering then
  fails with Laravel's view error). Only `null`, which is the default, renders.

### `formatType()` without a type and without datasets

It used to fail with an "Undefined array key" error. It now throws a `LogicException`
("Cannot determine the chart type: call type() or add a dataset first."). Set a type with `type()` or add a dataset.

### `options()` and `plugins`

`options()` converts a Collection first, and only wraps a non empty **string** `plugins` value in a `Raw`. An array or a
`Raw` value there used to crash (`preg_replace` on an array) or was inspected before the Collection conversion; it is now
stored as given.

### Formatting no longer changes the chart

`formatDatasets()` used to pad the values of the datasets stored in the chart, and `formatOptions()` of Echarts,
Frappe and Highcharts used to store computed options (`xAxis.data`, `xAxis.categories`, `colors`) in `$options`. Both now
work on copies:

- After rendering, `$chart->datasets[n]->values` keeps the values you gave it (before: padded with zeros).
- After rendering, `$chart->options` does not contain the computed `xAxis.data`, `xAxis.categories` or `colors`.
- Calling a `format*()` method twice, or rendering twice, always gives the same result.

Code that read those computed values back from `$chart->options` after rendering must compute them itself.
If you override `formatOptions()` to add computed options, override the new protected `resolveOptions(): array`
instead and return the options without assigning to `$this->options`.

## Tooling

- `phpstan-baseline.neon` is gone and PHPStan runs at level 9. If your project analyses code that extends these classes,
  the new native types and generics docblocks (`array<string, mixed>`, `Collection<int|string, mixed>`) may produce new
  findings on overrides.
- The `make:chart` stub starts with `declare(strict_types=1);` and a class docblock. Existing generated classes keep
  working.
- CI runs on `main` (8.x) and `6.x`.
