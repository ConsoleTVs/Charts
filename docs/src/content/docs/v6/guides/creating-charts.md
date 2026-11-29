---
title: Creating charts
description: Generate a chart class with php artisan make:chart in Charts 6.x, create instances, set labels, height and width, and see the full chart API.
sidebar:
  order: 1
---

## Generate a chart class

```bash
php artisan make:chart {Name} {Library?}
```

| Argument | Description |
| --- | --- |
| `Name` | The class name, for example `SalesChart`. It is created as `App\Charts\{Name}` in `app/Charts`. |
| `Library` | Optional. One of `chartjs`, `echarts`, `frappe`, `fusioncharts`, `highcharts` or `c3` (deprecated), case insensitive. Without it the `default_library` of `config/charts.php` is used. An unknown name fails with the list of available libraries. |

The generated class extends the base chart of the library. Put the configuration every instance shares in its constructor
**after** `parent::__construct()`, because that call creates the chart id and sets the library defaults.

## Create an instance

```php
$chart = new \App\Charts\SalesChart;
```

Create as many instances as you want. Each gets a random id of 25 lowercase letters and renders in its own container.

## Add labels

```php
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->labels($months->pluck('name')); // a Collection works too
```

Give one label per value. Datasets shorter than the labels are padded with zeros when formatted.

## Size and loader

```php
$chart->height(300);              // pixels, an int
$chart->width(600);
$chart->loader(false);            // hide the loading spinner
$chart->loaderColor('#4f46e5');
```

## Chart API

| Method | Description |
| --- | --- |
| `dataset(string $name, string $type, $data)` | Adds a dataset (array or Collection) and returns **the dataset**. |
| `labels($labels)` | Sets the labels (array or Collection). |
| `options($options, bool $overwrite = false)` | Merges library options; replaces them with `$overwrite = true`. |
| `type(string $type)` | Forces the chart type. Without it the type of the first dataset is used. |
| `height(int $height)`, `width(int $width)` | Size of the container in pixels. |
| `container(?string $view = null)`, `script(?string $view = null)` | Without an argument they render the HTML and the JavaScript. With a view name they set a custom view. |
| `load(string $url)` | API mode: the browser fetches its data from `$url`. |
| `api()`, `apiWithLabels()` | The JSON for the endpoint behind `load()`. |
| `loader(bool $loader)`, `loaderColor(string $color)` | The loading spinner. |
| `setScriptAttribute(string $key, string $value)` | An attribute for the `<script>` tag, for example a CSP `nonce`. |
| `plugins($plugins, bool $overwrite = true)` | Chart.js plugins (names of JavaScript variables). |
| `rawObject(string $js)` | Marks a string as JavaScript. See [Raw callbacks](/v6/guides/raw-callbacks/). |
| `reset()` | Removes every option, including the library defaults. |

There is no `id()` method and no `<x-charts::chart>` component in 6.x; both arrived in [8.x](/getting-started/introduction/).
