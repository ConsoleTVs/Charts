---
title: Loading data over AJAX
description: Load chart data from an endpoint with load(), api() and apiWithLabels(), show the loader, and refresh the chart from JavaScript with the refresh function.
sidebar:
  order: 6
---

For slow queries, or data that changes without a page reload, let the browser fetch the data. The page renders at once
with a loading spinner; when the request succeeds the chart is drawn with the received data. This uses the browser
`fetch()` API.

## 1. Point the chart at an endpoint

```php
$chart = new \App\Charts\SalesChart;
$chart->load(route('charts.sales'));
```

In this mode the chart may have **no datasets** at all, and `script()` does not throw. Labels can still be set inline
with `labels()`, or come with the data (below).

## 2. Build the endpoint

`api()` returns the datasets, `apiWithLabels()` returns `{"labels": [...], "datasets": [...]}` so the labels can change
too. Both return a JSON string in the format of the library.

```php
Route::get('/charts/sales', function () {
    $chart = new \App\Charts\SalesChart;
    $chart->labels(['Jan', 'Feb', 'Mar']);
    $chart->dataset('Users', 'line', [10, 20, 30]);

    return response($chart->apiWithLabels(), 200, ['Content-Type' => 'application/json']);
})->name('charts.sales');
```

The chart script accepts both shapes, so you can start with `api()` and switch to `apiWithLabels()` later.

:::note
Build the endpoint chart with the **same class** as the page chart, so the dataset format matches the library.
:::

## Refresh from JavaScript

In API mode the script defines a refresh function named after the chart id. Call it to fetch again and update the chart
in place, optionally from a different URL (which also becomes the new URL for later calls):

```blade
<button onclick="{{ $chart->id }}_refresh()">Reload</button>
<button onclick="{{ $chart->id }}_refresh('/charts/sales?year=2024')">2024</button>
```

The URL of the data is in the global `{{ $chart->id }}_api_url`. While the request runs the chart shows the loader.

## The loader

The spinner is printed by `container()` and hidden once the chart exists.

```php
$chart->loader(false);              // hide it (the space it takes stays, so the layout does not jump)
$chart->loaderColor('#4f46e5');     // any CSS color
```

## Pushing data instead of pulling it

If the server knows when the data changed (a Livewire component, a websocket message), skip the request and send the
data: see [Live updates](/guides/live-updates/).
