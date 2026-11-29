# Upgrading from 6.x to 8.0

This guide lists every breaking change between 6.x and 8.0.0, with the change you need to make. It is a work in
progress: later 8.0 changes (Laravel and PHP requirements) are added to it by the pull requests that make them.

## There is no version 7

The version number 7 is skipped on purpose. An old, pulled "Chartisan" 7 release still has `^7` constraints in the wild,
and reusing the number could install the wrong package. Go from `^6.0` straight to `^8.0`.

The 6.x line stays available as the `6.x` branch and receives security and bug fixes only.

## Quick checklist

1. Move C3 charts to Billboard.js (see "Migrating from C3") and remove any use of `Balping\JsonRaw`.
2. Add native types to any class of yours that extends a package class and redeclares one of its properties or methods.
3. Check calls to `minimalist()`, `Chartjs\Dataset::label()`, `Frappe\Chart::hideLine()` and `Echarts\Chart::export()`.
4. Load the new major of every JavaScript library you use (Chart.js 4, ECharts 6, Highcharts 13, Frappe Charts 2,
   FusionCharts 4) and convert any option you wrote by hand in the old layout (see "JavaScript library upgrades").
5. Optional: the new Billboard.js, ApexCharts and Lightweight Charts libraries (see "New libraries"; mind the license
   notes of ApexCharts and the TradingView attribution of Lightweight Charts).
6. Optional: the `<x-charts::chart>` Blade component, live Livewire updates and Inertia props (see "Blade component,
   Livewire and Inertia"). If you `json_encode()` a chart, or published the package views, read its "Behavior to know
   about" list.
7. Run your test suite and your static analysis.

## JavaScript library upgrades

8.0 targets the latest major of every library. The package never bundles them, so the page must load the new major.
Option names written through the fluent helpers are converted for you; anything you pass by hand to `options()` (on a
chart or a dataset) uses the library's own names and must follow the library's migration guide.

| Library | 6.x targeted | 8.0 targets | CDN script |
| --- | --- | --- | --- |
| Chart.js | 2.x | 4.x | `https://cdn.jsdelivr.net/npm/chart.js@4` |
| ECharts | 5.x | 6.x | `https://cdn.jsdelivr.net/npm/echarts@6` |
| Highcharts | 9 to 11 | 13.x | `https://code.highcharts.com/13/highcharts.js` |
| Frappe Charts | 1.x | 2.x | `https://cdn.jsdelivr.net/npm/frappe-charts@2/dist/frappe-charts.umd.js` and `.../frappe-charts.min.css` |
| FusionCharts | 3.x | 4.x | `https://cdn.fusioncharts.com/fusioncharts/latest/fusioncharts.js` and `fusioncharts.charts.js` |

The libraries new in 8.0 (Billboard.js 4, ApexCharts 8, Lightweight Charts 5) are listed under "New libraries".

Highcharts and FusionCharts are commercial. You need your own license for any use their terms do not make free; this
package neither bundles nor licenses them.

The rendered scripts are tested against the real latest libraries (`tests/js`), so the options below are the ones the
libraries accept today.

### Chart.js 2 to 4

Chart.js 3 removed the array based option layout and Chart.js 4 kept the new one. The package follows it:

| Helper or default | 6.x output (Chart.js 2) | 8.0 output (Chart.js 4) |
| --- | --- | --- |
| default y axis | `scales.yAxes[0].ticks.beginAtZero` | `scales.y.beginAtZero` |
| `displayLegend()` | `legend.display` | `plugins.legend.display` |
| `legendPosition()` | `legend.position` | `plugins.legend.position` |
| `displayAxes()` | `scales.xAxes[0].display`, `scales.yAxes[0].display` | `scales.x.display`, `scales.y.display` |
| `displayAxes($on, true)` | `scale.display` | `scales.r.display` |
| `title()` | `title.{fontFamily,fontSize,fontColor,fontStyle}` | `plugins.title.{color, font.family, font.size, font.weight}` |
| `barWidth()` | `scales.xAxes[0].barPercentage` | `datasets.bar.barPercentage` |
| `Dataset::lineTension()` | `lineTension` | `tension` |

```php
// Before (6.x, Chart.js 2)
$chart->options([
    'scales' => ['yAxes' => [['ticks' => ['beginAtZero' => true, 'max' => 100]]]],
    'legend' => ['labels' => ['fontColor' => '#333']],
    'tooltips' => ['mode' => 'index'],
]);

// After (8.0, Chart.js 4)
$chart->options([
    'scales' => ['y' => ['beginAtZero' => true, 'max' => 100]],
    'plugins' => [
        'legend' => ['labels' => ['color' => '#333']],
        'tooltip' => ['mode' => 'index'],
    ],
]);
```

Other changes you may hit in your own options (see the
[Chart.js 3](https://www.chartjs.org/docs/latest/migration/v3-migration.html) and
[4](https://www.chartjs.org/docs/latest/migration/v4-migration.html) guides): `scaleLabel` is `title`, `gridLines` is
`grid`, `ticks.min`/`max` are `min`/`max` on the scale, `elements.rectangle` is `elements.bar`, and the polar and radar
`scale` option is `scales.r`.

Behavior and defaults that changed with the library:

- **Lines are straight by default.** Chart.js 2 drew curves (`lineTension` 0.4); Chart.js 3 and later default to
  `tension: 0`. Call `$dataset->lineTension(0.4)` to keep curves.
- **`horizontalBar` is gone.** Use the `bar` type and the new `$chart->horizontal()` helper (`indexAxis: 'y'`):

  ```php
  // Before
  $chart->dataset('Users', 'horizontalBar', [1, 2, 3]);

  // After
  $chart->dataset('Users', 'bar', [1, 2, 3]);
  $chart->horizontal();
  ```

- **The canvas is reused safely.** `<id>_create()` destroys a chart that already lives on the canvas before creating
  the new one (`Chart.getChart()`), so running the script twice (Turbo, Livewire) no longer fails with "Canvas is
  already in use".
- Tooltips, interaction modes and the radial chart defaults follow Chart.js 4 (for example the line chart default
  interaction mode is `nearest`).

### ECharts 5 to 6

- **New default theme.** ECharts 6 changed the default palette, and the default position and size of several
  components (the legend, for one, defaults to the bottom). Use the `v5` theme to get the old look back:

  ```php
  // Before: nothing to do, the ECharts 5 default theme
  // After: to keep the ECharts 5 look, load the theme file and select it
  //   <script src="https://cdn.jsdelivr.net/npm/echarts@6/theme/v5.js"></script>
  $chart->theme('v5');
  ```

  `theme()` and the public `$theme` property are otherwise unchanged (`default` still means "no theme", which is now
  the ECharts 6 look).
- **Axis names and labels** no longer overflow or overlap by default (`grid.outerBoundsMode`, `xAxis.nameMoveOverlap`
  and `yAxis.nameMoveOverlap` turn this off), so the plot area may shrink slightly.
- **`title()` writes `textStyle.fontWeight` as a string**: `'bold'` or `'normal'`. 6.x sent the boolean `$bold`, which
  ECharts does not document.
- **Refreshing with fewer datasets removes the old series.** `<id>_refresh()` merges with `replaceMerge: ['series']`;
  before, series that were not in the new payload stayed on the chart.
- **`tooltip.valueFormatter`** (set through your own `options()`) receives `(value, dataIndex)` in ECharts 6; adjust
  formatters that took only the value.
- The script disposes an ECharts instance that is already bound to the element before calling `echarts.init()`.

### Highcharts to 13

The options the package writes (`credits`, `title`, `xAxis.categories`, `legend.enabled`, `xAxis.visible`,
`plotOptions.pie.innerSize`, ...) are unchanged in Highcharts 13, so the helpers behave as before. Highcharts 13
itself redesigned gauge and polar pane defaults, requires `modules/data-sorting.js` for `dataSorting`, and wraps
`useHTML` labels in a `div`; see the [Highcharts changelog](https://changelog.highcharts.com/).

- **Refreshing with fewer datasets removes the old series.** `<id>_refresh()` calls `update({series}, true, true)`
  (one to one); before, the extra series stayed.
- The script destroys a chart left by an earlier run before creating a new one.
- Load the accessibility module (`https://code.highcharts.com/13/modules/accessibility.js`) to avoid Highcharts'
  console warning, or set `accessibility.enabled` to `false` through `options()`.

### Frappe Charts 1 to 2

- **The browser global changed.** The 2.x UMD build exposes `window['frappe-charts']`, not `window.frappe`. The script
  view uses `window['frappe-charts'].Chart`. Load the `frappe-charts@2` files from the table above (the stylesheet is
  separate). If your own JavaScript used `new frappe.Chart(...)` for this chart, update it.
- **`hideDots()` writes `lineOptions.showDots` (inverted).** Frappe Charts 2 replaced `hideDots` with `showDots` and
  hides the dots by default:

  ```php
  // Before: options['lineOptions'] = ['hideDots' => true]
  $chart->hideDots(true);
  // After: the same call writes options['lineOptions'] = ['showDots' => false]
  $chart->hideDots(false); // dots visible: ['showDots' => true]
  ```

  If you used `options(['lineOptions' => ['hideDots' => ...]])` by hand, use `showDots`.
- Frappe Charts 2 draws narrower bars by default (`spaceRatio` 0.5); the package still sets 0.75, as in 6.x, so call
  `spaceRatio(0.5)` for the new default look. Styling now uses CSS variables (`--charts-label-color`, ...), and the y
  axis starts at zero for bar charts.

### FusionCharts 3 to 4

No option the package writes changed. FusionCharts 4 still ships `fusioncharts.js` (core) and
`fusioncharts.charts.js` (chart types) as separate files, and unlicensed use shows a watermark. The script now calls
`dispose()` on a chart left by an earlier run of the script before creating a new one.

## New libraries

8.0 adds three libraries. Nothing existing changes; use them through `php artisan make:chart Name <library>` (the
name is case insensitive) or by extending the class directly. As with every library, the package does not bundle them:
load the CDN scripts yourself.

| Library | Chart class | Targets | CDN script |
| --- | --- | --- | --- |
| Billboard.js | `Classes\Billboard\Chart` | 4.x | `https://cdn.jsdelivr.net/npm/billboard.js@4/dist/billboard.pkgd.min.js` and `.../billboard.min.css` |
| ApexCharts | `Classes\Apexcharts\Chart` | 8.x | `https://cdn.jsdelivr.net/npm/apexcharts@8/dist/apexcharts.min.js` |
| TradingView Lightweight Charts | `Classes\Lightweightcharts\Chart` | 5.x | `https://cdn.jsdelivr.net/npm/lightweight-charts@5/dist/lightweight-charts.standalone.production.js` |

Billboard.js is MIT. Take note of the other two licenses:

- **ApexCharts is dual licensed.** The free Community license covers individuals, non-profits, educators and
  organizations whose annual revenue, operating budget or funding is under USD 2 million; every larger organization
  needs a paid commercial license, and shipping it inside a product you distribute needs the OEM license. The package
  neither bundles nor licenses it: check that you qualify before you load it.
- **Lightweight Charts requires attribution (Apache-2.0 plus the TradingView notice).** You must credit TradingView and
  link to <https://www.tradingview.com> on the page. The library's logo in the corner of the chart
  (`layout.attributionLogo`) does this, so the package keeps it ON by default and offers no helper to turn it off. Only
  set `options(['layout' => ['attributionLogo' => false]])` if the page already carries the notice and the link.

```php
use ConsoleTVs\Charts\Classes\Apexcharts;
use ConsoleTVs\Charts\Classes\Lightweightcharts;

$apex = new Apexcharts\Chart;
$apex->labels(['Jan', 'Feb', 'Mar']);
$apex->dataset('Orders', 'column', [3, 5, 4]);
$apex->dataset('Trend', 'line', [2, 4, 5]);        // mixed types per series

$prices = new Lightweightcharts\Chart;
$prices->labels(['2025-01-02', '2025-01-03']);      // labels are the time axis
$prices->dataset('Close', 'line', [101.5, 103.2]);
$prices->dataset('Price', 'candlestick', [[100, 104, 99, 101.5], [101.5, 105, 101, 103.2]]);  // [open, high, low, close]
```

ApexCharts 8 turns the category axis of every non bar chart into a numeric one and keeps the labels in the axis label
formatter; only bar charts keep them in the resolved `xaxis.categories`. Lightweight Charts needs strictly ascending
`YYYY-MM-DD` strings or UTC timestamps (seconds) as labels.

## Blade component, Livewire and Inertia

8.0 makes the three common ways of rendering a chart first class. Nothing existing changes: `container()` and
`script()` keep working as before. No extra package is needed (Livewire and Inertia are only required in your own app).

### `<x-charts::chart>`

```blade
<x-charts::chart :chart="$chart" class="rounded border p-4" />
```

One tag prints the container and the script inside a `<div wire:ignore>` wrapper; every other attribute (`class`,
`style`, `id`, `data-*`) lands on that wrapper. Use it instead of `{!! $chart->container() !!}{!! $chart->script() !!}`.
The `@chart` directive was left out on purpose: the tag is already one line and a directive would add a second way to
do the same thing.

### Livewire 4

Verified against Livewire 4 (`livewire/livewire` 4.x, Laravel 11-13): `wire:ignore` stops the DOM morph from touching
the chart, `wire:navigate` re-runs the script (the existing `livewire:navigated` handling already covers it), and
`$this->dispatch()` emits a browser `CustomEvent` on `window` whose `detail` holds the named parameters.

Rules for a Livewire component:

1. Build the chart in `render()` or a method, never in a public property (Livewire cannot serialize it).
2. Give it a stable id with `->id('sales_chart')`. Without it every re-render creates a new random id, a new element
   and a new script. The id must be a JavaScript identifier (letters, digits, `_`, `$`, no leading digit), otherwise
   `InvalidArgumentException`; two charts on a page need different ids.
3. To change the data without re-rendering, dispatch `charts:update` with `updatePayload()`:

```php
use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Livewire\Component;

class Sales extends Component
{
    public int $year = 2025;

    public function chart(): Chart
    {
        $chart = (new Chart)->id('sales_chart')->labels(['Jan', 'Feb', 'Mar']);
        $chart->dataset('Users', 'line', Stats::forYear($this->year));

        return $chart;
    }

    public function updatedYear(): void
    {
        // Sends {id, labels, datasets} to the browser; the chart updates in place and keeps its state.
        $this->dispatch('charts:update', ...$this->chart()->updatePayload());
    }

    public function render()
    {
        return view('livewire.sales', ['chart' => $this->chart()]);
    }
}
```

```blade
<div>
    <x-charts::chart :chart="$chart" />
</div>
```

The contract: the script of every chart listens for the `charts:update` event on `window`; when `event.detail.id` is the
chart's id it calls `<id>_update({labels, datasets})`, which uses the same library specific update code as
`<id>_refresh()`. `labels` is optional; `datasets` are in the library's own format (what `updatePayload()` and
`apiWithLabels()` produce). Plain JavaScript works the same way:

```js
window.dispatchEvent(new CustomEvent('charts:update', { detail: { id: 'sales_chart', labels, datasets } }));
```

`updatePayload()` throws a `LogicException` when a dataset holds `rawObject()` JavaScript, because it cannot travel
inside an event; options are not part of the payload, so callbacks in `options()` are fine for live updates.

Caveats: a chart that first appears in a later Livewire response (for example inside an `@if` that becomes true) is
inserted by the morph without executing its `<script>`; render it on the first load and toggle it with CSS
(`hidden`/`x-show`), or wrap the script in Livewire's `@script`. The `charts:update` listener sits on `window`, so it
also receives events dispatched with `dispatch()` from any component or from `Livewire.dispatch()`.

### Inertia 3 (React, Vue, Svelte)

A chart is now `Arrayable` and `JsonSerializable`, so it can be an Inertia prop directly:

```php
return Inertia::render('Dashboard', ['chart' => (new Chart)->id('sales')->labels($labels)]);
```

`$chart->toArray()` returns a plain structure:

| Key | Value |
| --- | --- |
| `library` | lower case library name: `apexcharts`, `billboard`, `chartjs`, `echarts`, `frappe`, `fusioncharts`, `highcharts`, `lightweightcharts` |
| `type` | the chart type (the first dataset's type when none is set, `''` without datasets) |
| `id` | the chart id (use `->id()` for a stable one) |
| `labels` | the labels, in the library's shape (FusionCharts: `[{label}]`) |
| `datasets` | the library formatted datasets, padded to the labels, exactly what `formatDatasets()` prints |
| `options` | the resolved options (including computed ones such as the ECharts `xAxis.data`); `[]` when empty |
| `height`, `width` | as set (`int`, `string` or `null`) |
| `cdn` | a pinned CDN script URL of the library's major |

Not included: the API URL of `load()`, the Chart.js `plugins` and the ECharts `theme`. **Raw JavaScript cannot be sent as
JSON**: if the options or a dataset contain a `rawObject()` value, `toArray()` (and so `json_encode($chart)`) throws a
`LogicException` naming the path (`options.plugins.tooltip.callbacks.label`). The alternatives (an `{"__raw": "..."}`
marker the browser would `eval`, or silently dropping it) are either a code injection channel or a hidden bug. Set
callbacks in the front end component instead.

React 19, Vue 3 and Svelte 5 components, and `renderChart()` (tested against the real Chart.js 4 and ECharts 6), are in
[docs-snippets/](docs-snippets/README.md).

### Behavior to know about

- `json_encode($chart)` used to dump the public properties; it now returns `toArray()` (`BaseChart` implements
  `JsonSerializable`). Code that relied on the old dump should read the properties directly. It throws for Raw values.
- `Fusioncharts\Chart` no longer overrides `formatLabels()`; it overrides the new protected `exportLabels(): array`,
  and `formatLabels()` output is unchanged. A subclass that overrode `formatLabels()` keeps working for scripts, but
  should override `exportLabels()` so `toArray()` and `updatePayload()` agree.
- Every `script.blade.php` now defines `function <id>_update(payload)` (also without API mode) and the init partial adds
  a `window` listener for `charts:update`; rendered scripts are longer. Apps that published the views must add both: see
  `src/Views/<library>/script.blade.php` and `src/Views/init.blade.php`.
- New public methods: `BaseChart::id()`, `updatePayload()`, `toArray()`, `jsonSerialize()`.

## Removed

### C3

The C3 library is gone: the `ConsoleTVs\Charts\Classes\C3` and `ConsoleTVs\Charts\Features\C3` namespaces, the
`charts::c3.*` views and `php artisan make:chart Name c3` (it now fails with `Unknown library "c3"`, like any other
unknown name). If `config/charts.php` has `'default_library' => 'C3'`, change it.

C3 is no longer maintained upstream. Billboard.js is the maintained fork of C3 with the same style of API, and 8.0 ships
it as the `Billboard` library.

#### Migrating from C3

Change the base class, load Billboard.js instead of C3 (and its CSS), and rename the helpers:

| C3 (6.x) | Billboard (8.0) |
| --- | --- |
| `use ConsoleTVs\Charts\Classes\C3\Chart` | `use ConsoleTVs\Charts\Classes\Billboard\Chart` |
| `legend(false)` | `displayLegend(false)` |
| `tooltip(false)` | `tooltip(false)` |
| `grid(true)` | `options(['grid' => ['x' => ['show' => true], 'y' => ['show' => true]]])` |
| `c3.min.js`, `c3.min.css` and D3 v3/v5 | `billboard.pkgd.min.js` (D3 included) and `billboard.min.css` |

```php
// Before (6.x, C3)
use ConsoleTVs\Charts\Classes\C3\Chart;

$chart = new Chart;
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'spline', [10, 20, 30]);
$chart->legend(false);

// After (8.0, Billboard.js)
use ConsoleTVs\Charts\Classes\Billboard\Chart;

$chart = new Chart;
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'spline', [10, 20, 30]);
$chart->displayLegend(false);
```

The type names (`line`, `spline`, `bar`, `area`, `pie`, `donut`, `gauge`, ...) are the same. Billboard.js reads the
labels as `axis.x.categories` on a category axis, so they are not a separate option any more, and options you passed by
hand to `options()` follow the Billboard.js names (the `data` and `bindto` options are owned by the script). Set
`'default_library' => 'Billboard'` in `config/charts.php` if you used C3 there.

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
