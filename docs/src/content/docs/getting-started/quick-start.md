---
title: Quick start
description: Create a chart class, add labels and a dataset, load Chart.js and render the chart in Blade in under five minutes.
sidebar:
  order: 4
---

This takes a chart from nothing to the screen with Chart.js. Any other library works the same way: only the class
name, the dataset types and the script tag change.

## 1. Generate a chart class

```bash
php artisan make:chart SalesChart chartjs
```

This creates `app/Charts/SalesChart.php`, a class that extends `ConsoleTVs\Charts\Classes\Chartjs\Chart`.

## 2. Build the chart in a controller

```php
use App\Charts\SalesChart;

class DashboardController
{
    public function __invoke()
    {
        $chart = new SalesChart;
        $chart->height(320);
        $chart->labels(['Jan', 'Feb', 'Mar']);
        $chart->dataset('Users', 'line', [10, 20, 15])->color('#4f46e5');

        return view('dashboard', ['chart' => $chart]);
    }
}
```

`height()` sets the size of the chart in pixels (or a CSS size such as `'50vh'`). `dataset()` takes a name, a type of the library and the values (an array or a Collection), and returns the dataset so
you can chain helpers such as `color()`.

## 3. Render it in Blade

```blade
{{-- resources/views/dashboard.blade.php --}}
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>

<x-charts::chart :chart="$chart" />
```

The component prints the container and the script. Load the library before it, as above. If you prefer two calls:

```blade
{!! $chart->container() !!}
{!! $chart->script() !!}
```

Open the page and the chart appears after the library has loaded.

## What next

- Customize it: [options](/guides/options/), [datasets](/guides/datasets/) and the helpers of your [library](/libraries/overview/).
- Load the data separately: [Loading data over AJAX](/guides/loading-data/).
- Update it live: [Live updates](/guides/live-updates/) and [Livewire](/integrations/livewire/).
- See everything in one place: [A complete example](/guides/full-example/).
