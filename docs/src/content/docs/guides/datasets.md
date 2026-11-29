---
title: Datasets
description: Add datasets with dataset(), feed them arrays, Collections and Eloquent results, and customize each series with dataset options and helpers.
sidebar:
  order: 2
---

## `dataset()`

```php
$chart->dataset(string $name, string $type, array|Collection $data): DatasetClass;
```

| Parameter | Description |
| --- | --- |
| `$name` | The series name, used as the legend entry. |
| `$type` | The series type **as the JavaScript library names it** (`line`, `bar`, `pie` in Chart.js; `column` in Highcharts; `candlestick` in Lightweight Charts). The [library pages](/libraries/overview/) list them. |
| `$data` | One value per label, as an array or a Collection. A Collection is converted to an array. |

`dataset()` returns the new **dataset**, not the chart, so dataset helpers chain on it. Keep a reference to the chart if
you need to keep calling chart methods:

```php
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'line', [10, 20, 30])->color('#4f46e5')->fill(false);
$chart->dataset('Orders', 'bar', collect([3, 2, 1]));
```

Datasets keep the order they were added in and there is no limit. The chart type is the type of the first dataset
unless you call `$chart->type('...')`. Mixed types in one chart (a bar and a line) work where the library supports
them: Chart.js, ECharts, Highcharts, ApexCharts and FusionCharts do.

## From the database

Eloquent returns Collections, which `dataset()` and `labels()` accept directly.

```php
use App\Models\User;

$perDay = User::query()
    ->where('created_at', '>=', today()->subDays(6))
    ->get()
    ->groupBy(fn (User $user) => $user->created_at->toDateString())
    ->map->count();

$chart->labels($perDay->keys());
$chart->dataset('Sign-ups', 'line', $perDay->values());
```

Or let the database do the counting:

```php
$rows = User::query()
    ->selectRaw('age, count(*) as total')
    ->groupBy('age')
    ->orderBy('age')
    ->pluck('total', 'age');

$chart->labels($rows->keys());
$chart->dataset('Users per age', 'bar', $rows->values());
```

## Customize one dataset

A dataset has its own `options()` method with the same merge behavior as the chart one. The options go to that series,
in the library's own naming, so the library docs are the reference:

```php
$chart->dataset('Sample', 'line', [1, 2, 3])->options([
    'borderColor' => '#ff0000', // Chart.js
]);
```

Most libraries add helpers that write the common options for you (`color()`, `backgroundColor()`, `fill()`,
`lineTension()`, `dashed()`, ...). The helpers of each library are generated from the source on its
[library page](/libraries/overview/).

## Changing a dataset later

The dataset object is public API: `$dataset->values([1, 2, 3])` replaces its values and `$dataset->type('bar')` its type;
both return the dataset.
