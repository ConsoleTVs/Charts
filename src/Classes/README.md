# Charts Classes

The objects you build charts with. One shared core and one pair of classes per JavaScript library.

## Layout

| Path | Role |
| --- | --- |
| `BaseChart.php` | Library independent chart: state (labels, datasets, options, loader, size), fluent setters, `format*()` methods that produce the JavaScript fragments, and `container()` / `script()` rendering. |
| `DatasetClass.php` | One data series: name, type, values, options, and `matchValues()` padding. |
| `<Lib>/Chart.php` | Library chart. Sets the view names, the dataset class and default options, and overrides `format*()` where the library needs a different shape. |
| `<Lib>/Dataset.php` | Library dataset. Implements `format()`, the array the JavaScript library receives for this series. |

Libraries: `Apexcharts`, `Billboard`, `Chartjs`, `Echarts`, `Frappe`, `Fusioncharts`, `Highcharts`, `Lightweightcharts`. The folder names are also what
`php artisan make:chart` accepts (case insensitive).

## Core concepts

- **Chart**: holds `labels`, `datasets`, `options` and loading settings in public properties. Setters return the chart,
  so calls chain.
- **Dataset**: created by `$chart->dataset($name, $type, $values)`, which returns the *dataset* (not the chart) so
  you can chain its helpers (`->color()`). Each library's dataset class has its own helpers from `src/Features`.
- **Options**: free form arrays in the JavaScript library's own naming, merged recursively by `options()`. Wrap
  callbacks with `rawObject()` so they are printed as JavaScript instead of strings.
- **Rendering**: `container()` and `script()` render the Blade views under `src/Views`. The chart is passed to them
  as `$chart`, and the views call the `format*()` methods.
- **Plain data**: `toArray()` (also `json_encode($chart)` and Inertia props) gives `library`, `type`, `id`, `labels`,
  `datasets`, resolved `options`, `height`, `width` and `cdn`; `updatePayload()` gives `id`, `labels` and `datasets` for a
  live update (Livewire `dispatch('charts:update', ...)`). Both throw a `LogicException` when a Raw value is present.
  `id('stable_id')` sets a validated, stable id.
- **Inline or API mode**: inline charts embed their data in the page. `load($url)` makes the browser fetch it from an
  endpoint that returns `api()` (datasets) or `apiWithLabels()` (labels and datasets).

## Typical usage

```php
use ConsoleTVs\Charts\Classes\Chartjs\Chart;

$chart = new Chart;
$chart->title('Sales')->displayLegend(true);   // helper from Features\Chartjs\Chart
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'line', [10, 20, 30])->color('#3490DC')->fill(false);
$chart->dataset('Orders', 'bar', [5, 15, 25]);
```

```blade
{!! $chart->container() !!}
{!! $chart->script() !!}
```

API mode:

```php
// page
$chart = (new Chart)->load(route('charts.sales'));

// route 'charts.sales'
return response($chart->apiWithLabels(), 200, ['Content-Type' => 'application/json']);
```

Generate a chart class of your own with `php artisan make:chart SalesChart highcharts` and fill it in its constructor.

## Caveats

- Public properties (`id`, `datasets`, `labels`, `options`, `height`, `width`, ...) are part of the public API; do not
  rename or retype them.
- Rendering `script()` throws when there are no datasets and no `load()` URL.
- `formatDatasets()` pads a copy of each dataset with zeros up to the number of labels; the datasets you hold are not modified.
- Echarts, Frappe and Highcharts add computed options (labels, colors) through `resolveOptions()`, on a copy: formatting never changes `$options`.
- `formatType()` throws a `LogicException` when there is no chart type and no dataset.
- `script()` only checks for datasets when rendering; `container('')` and `script('')` set an empty view name instead of rendering.
- `toArray()` and `updatePayload()` refuse `rawObject()` values: JavaScript cannot travel as data. `toArray()` leaves out
  the API URL, the Chart.js `plugins` and the ECharts `theme`; an empty `options` encodes as `[]`.
- `json_encode($chart)` returns `toArray()`, not the public properties (changed in 8.0.0).
- Never put untrusted input into `rawObject()` or a `Raw`: it is printed verbatim inside a `<script>`.
- Where the libraries differ (option names, accepted types) the library's own documentation is the reference.

## Related

`src/Features` (fluent helpers used by these classes), `src/Support` (`Raw`, `Json`), `src/Views` (rendering).
