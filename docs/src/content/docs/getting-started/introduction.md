---
title: Introduction
description: What the Charts package is, why a Laravel package for charts that are drawn in JavaScript, and what 8.x supports.
sidebar:
  order: 1
---

Charts is a Laravel package that renders charts from PHP. You describe a chart (labels, datasets, options) in a PHP
class and print it in a Blade view. The package writes the HTML and the JavaScript for one of eight charting
libraries, can load the data over AJAX with a loading animation, updates charts live from Livewire and passes them as
props to Inertia.

```php
$chart = new \App\Charts\SalesChart;
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'line', [10, 20, 15]);
```

```blade
<x-charts::chart :chart="$chart" />
```

## Why a Laravel package for charts?

Charts are drawn in JavaScript, but the data they show usually comes from your database, and Laravel is the one that
reads it. Without a package you build the JSON, pass it to the view and write the same bootstrap JavaScript for every
chart. With Charts the chart is a PHP object next to the query that feeds it, and you keep the full power of the
JavaScript library:

- `options()` takes the option API of the library you chose, so nothing is hidden behind the package.
- The chart instance is stored in `window.<id>`, so you can still call the native library from your own JavaScript.
- Fluent helpers (`title()`, `color()`, `displayLegend()`, ...) cover the common options without reading the library docs.

## What is in 8.x

| | |
| --- | --- |
| Requirements | PHP 8.3 or newer, Laravel 12 or 13 |
| Libraries | Chart.js 4, ECharts 6, Highcharts 13, ApexCharts 8, Billboard.js 4, Frappe Charts 2, FusionCharts 4, Lightweight Charts 5 |
| Rendering | `container()` and `script()`, or the `<x-charts::chart>` Blade component |
| Data | Inline, or loaded over AJAX with `load()` and refreshed from JavaScript |
| Live updates | Livewire 4 with the `charts:update` event |
| Inertia | `toArray()` props for React, Vue and Svelte |

The JavaScript libraries are **not bundled**. Your page loads the one you use (a CDN script tag or your bundler); see
[Libraries](/libraries/overview/) for the exact tags.

## Using version 6?

6.x is the maintenance line (PHP 8.2+, Laravel 11 to 13, security and bug fixes only). Its documentation is under
[6.x](/v6/). Moving to 8.x? Follow [Upgrading from 6.x to 8.0](/upgrading/6x-to-8/).

## Next steps

1. [Install the package](/getting-started/installation/).
2. [Configure the default library](/getting-started/configuration/).
3. [Draw your first chart](/getting-started/quick-start/).
