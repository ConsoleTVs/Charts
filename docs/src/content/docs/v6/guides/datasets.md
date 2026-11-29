---
title: Datasets
description: Add datasets with dataset() in Charts 6.x, feed them arrays, Collections and Eloquent results, and customize each series.
sidebar:
  order: 2
---

## `dataset()`

```php
$chart->dataset(string $name, string $type, $data);
```

| Parameter | Description |
| --- | --- |
| `$name` | The series name, used as the legend entry. |
| `$type` | The series type **as the JavaScript library names it** (`line`, `bar`, `pie` in Chart.js; `column` in Highcharts). See [Libraries](/v6/libraries/overview/). |
| `$data` | One value per label, as an array or a Collection. |

`dataset()` returns the new **dataset**, not the chart, so dataset helpers chain on it:

```php
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'line', [10, 20, 30])->color('#4f46e5')->fill(false);
$chart->dataset('Orders', 'bar', collect([3, 2, 1]));
```

The chart type is the type of the first dataset unless you call `$chart->type('...')`.

## From the database

Eloquent returns Collections, which `dataset()` and `labels()` accept directly.

```php
use App\Models\User;

$rows = User::query()
    ->selectRaw('age, count(*) as total')
    ->groupBy('age')
    ->orderBy('age')
    ->pluck('total', 'age');

$chart->labels($rows->keys());
$chart->dataset('Users per age', 'bar', $rows->values());
```

## Customize one dataset

A dataset has its own `options()` method with the same merge behavior as the chart one. The options go to that series, in the
library's naming:

```php
$chart->dataset('Sample', 'line', [1, 2, 3])->options([
    'borderColor' => '#ff0000', // Chart.js
]);
```

The helpers of each library (`color()`, `backgroundColor()`, `fill()`, `lineTension()`, `dashed()`, ...) are listed on its
[library page](/v6/libraries/overview/).
