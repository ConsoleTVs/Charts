---
title: Options and helpers
description: Pass any option of the JavaScript library with options() in Charts 6.x, merge or overwrite them, and use the fluent helpers.
sidebar:
  order: 3
---

## `options()`

`options()` accepts the option API of the library you chose, in that library's naming, so anything the library can do is
available. With ECharts, for example, the tooltip is `tooltip.show`
([ECharts docs](https://echarts.apache.org/en/option.html#tooltip.show)):

```php
$chart->options([
    'tooltip' => ['show' => false],
]);
```

Options **merge** into the existing ones with `array_replace_recursive()`, so you can call `options()` several times and
the library defaults keep working. Lists merge by index.

```php
$chart->options($newOptions);          // merge
$chart->options($newOptions, true);    // replace everything
$chart->reset();                       // the same as options([], true)
```

## Fluent helpers

Every library ships helpers for the common options. They call `options()` for you, return the chart, and chain:

```php
$chart->title('Sales')->displayLegend(false)->legendPosition('bottom');
$chart->dataset('Users', 'line', [1, 2, 3])->color('#4f46e5');
```

Names repeat across libraries, but the arguments follow each library. The list of each is on its
[library page](/v6/libraries/overview/). Note that `minimalist()` means different things in 6.x: Chart.js
`minimalist(bool $display)` and ECharts `minimalist(bool $minimalist = true)` hide with `true`, while the Highcharts
`minimalist(bool $display = false)` does nothing when called bare. 8.x made them consistent.

## Options that run JavaScript

Callbacks need [`rawObject()`](/v6/guides/raw-callbacks/), which has security rules.
