---
title: Quick start
description: Create a chart class, add labels and a dataset, load Chart.js 2 and render the chart in Blade with Charts 6.x.
sidebar:
  order: 4
---

## 1. Generate a chart class

```bash
php artisan make:chart SalesChart chartjs
```

This creates `app/Charts/SalesChart.php`, which extends `ConsoleTVs\Charts\Classes\Chartjs\Chart`.

## 2. Build the chart in a controller

```php
use App\Charts\SalesChart;

$chart = new SalesChart;
$chart->height(320);
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'line', [10, 20, 15])->color('#4f46e5');

return view('dashboard', ['chart' => $chart]);
```

## 3. Render it in Blade

```blade
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>

{!! $chart->container() !!}
{!! $chart->script() !!}
```

Load the library before `script()`. The chart appears once the page has loaded.

## What next

- [Creating charts](/v6/guides/creating-charts/), [datasets](/v6/guides/datasets/) and [options](/v6/guides/options/).
- [Rendering](/v6/guides/rendering/) and [loading data over AJAX](/v6/guides/loading-data/).
- [A complete example](/v6/guides/full-example/).
