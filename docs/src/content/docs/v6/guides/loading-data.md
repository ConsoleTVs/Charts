---
title: Loading data over AJAX
description: Load Charts 6.x chart data from an endpoint with load(), api() and apiWithLabels(), show the loader and refresh from JavaScript.
sidebar:
  order: 6
---

For slow queries, or data that changes without a page reload, let the browser fetch the data. The page renders at once
with a loading spinner; when the request succeeds the chart is drawn. This uses the browser `fetch()` API.

## 1. Point the chart at an endpoint

```php
$chart = new \App\Charts\SalesChart;
$chart->load(route('charts.sales'));
```

In this mode the chart may have no datasets and `script()` does not throw. Labels can be set inline with `labels()`.

## 2. Build the endpoint

`api()` returns the datasets, `apiWithLabels()` returns `{"labels": [...], "datasets": [...]}` so the labels can change too.
Both return a JSON string in the format of the library.

```php
Route::get('/charts/sales', function () {
    $chart = new \App\Charts\SalesChart;
    $chart->dataset('Users', 'bar', [3, 4, 1]);
    $chart->dataset('Orders', 'line', [1, 4, 3]);

    return response($chart->api(), 200, ['Content-Type' => 'application/json']);
})->name('charts.sales');
```

The script and `<id>_refresh()` accept both shapes. The labels from `apiWithLabels()` are applied to Chart.js, Highcharts,
ECharts, Frappe and FusionCharts; C3 accepts the shape but ignores the labels.

## Refresh from JavaScript

```blade
<button onclick="{{ $chart->id }}_refresh()">Reload</button>
<button onclick="{{ $chart->id }}_refresh('/charts/sales?year=2024')">2024</button>
```

The URL of the data is in the global `{{ $chart->id }}_api_url`.

## The loader

```php
$chart->loader(false);              // hide the spinner
$chart->loaderColor('#4f46e5');     // any CSS color
```
