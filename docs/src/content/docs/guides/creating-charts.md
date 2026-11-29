---
title: Creating charts
description: Generate a chart class with php artisan make:chart, create instances, set labels, height and width, and meet the full chart API.
sidebar:
  order: 1
---

## Generate a chart class

```bash
php artisan make:chart {Name} {Library?}
```

| Argument | Description |
| --- | --- |
| `Name` | The class name, for example `SalesChart` or `LatestUsers`. It is created as `App\Charts\{Name}` in `app/Charts`. |
| `Library` | Optional. One of `apexcharts`, `billboard`, `chartjs`, `echarts`, `frappe`, `fusioncharts`, `highcharts`, `lightweightcharts` (case insensitive). Without it the `default_library` of [`config/charts.php`](/getting-started/configuration/) is used. An unknown name fails with the list of available libraries. |

```bash
php artisan make:chart SalesChart highcharts
```

The generated class extends the base chart of the library and does nothing else yet:

```php
namespace App\Charts;

use ConsoleTVs\Charts\Classes\Highcharts\Chart;

class SalesChart extends Chart
{
    public function __construct()
    {
        parent::__construct();
    }
}
```

Put the configuration every instance shares (title, height, colors, default options) in the constructor **after**
`parent::__construct()`, because that call creates the chart id and sets the library defaults. You can also use a
library chart directly, without generating a class: `new \ConsoleTVs\Charts\Classes\Chartjs\Chart`.

## Create an instance

```php
$chart = new \App\Charts\SalesChart;
```

Create as many instances as you like. Each gets its own random id (25 lowercase letters), so every chart renders in its
own container. Use [`id()`](/guides/javascript-api/#stable-ids) when something outside the page must find the same
chart again, for example a Livewire component.

## Add labels

```php
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->labels($months->pluck('name')); // a Collection works too
```

Labels are shared by every dataset (the X axis of most charts, the slices of a pie). `labels()` replaces the previous
labels. Give one label per value: datasets shorter than the labels are padded with zeros when the chart is formatted
(on a copy, the dataset you hold is not changed).

## Add datasets, options and the rest

- [Datasets](/guides/datasets/): `dataset()` and the dataset helpers.
- [Options](/guides/options/): `options()`, the fluent helpers, `reset()`.
- [Raw JavaScript callbacks](/guides/raw-callbacks/): `rawObject()` and its security rules.
- [Rendering](/guides/rendering/): `container()`, `script()` and the Blade component.
- [Loading data over AJAX](/guides/loading-data/): `load()`, `api()` and `apiWithLabels()`.

## Size and loader

```php
$chart->height(300);        // pixels
$chart->height('50vh');     // or any CSS size
$chart->width('100%');
$chart->loader(false);      // hide the loading spinner
$chart->loaderColor('#4f46e5');
```

A size is an `int` (pixels) or a `string` (a CSS size). Strings are escaped for the place they are printed in, so they
may come from untrusted input. `0` or an empty string prints no size.

## Chart API

| Method | Description |
| --- | --- |
| `dataset(string $name, string $type, array\|Collection $data)` | Adds a dataset and returns **the dataset**, so you can chain its helpers. |
| `labels(array\|Collection $labels)` | Sets the labels. |
| `options(array\|Collection $options, bool $overwrite = false)` | Merges library options (replaces them with `$overwrite = true`). |
| `type(string $type)` | Forces the chart type. Without it the type of the first dataset is used. |
| `height(int\|string $height)`, `width(int\|string $width)` | Size of the container. |
| `id(string $id)` | A stable id, which must be a valid JavaScript identifier. |
| `container(?string $view = null)`, `script(?string $view = null)` | Without an argument they render the HTML and the JavaScript. With a view name they set a custom view and return the chart. |
| `load(string $url)` | API mode: the browser fetches its data from `$url`. |
| `api()`, `apiWithLabels()` | The JSON for the endpoint behind `load()`. |
| `updatePayload()`, `toArray()` | Plain data for [live updates](/guides/live-updates/) and [Inertia](/integrations/inertia/). |
| `loader(bool $loader)`, `loaderColor(string $color)` | The loading spinner. |
| `setScriptAttribute(string $key, string $value)` | An attribute for the `<script>` tag, for example a CSP `nonce`. |
| `plugins(array\|Collection $plugins, bool $overwrite = true)` | Chart.js plugins (names of JavaScript variables). |
| `rawObject(string $js)` | Marks a string as JavaScript. Read the [security notes](/guides/raw-callbacks/) first. |
| `reset()` | Removes every option, including the library defaults. |

Library specific helpers (`title()`, `displayLegend()`, ...) are listed on each [library page](/libraries/overview/).
Every public method has a docblock with an example in the PHP source.
