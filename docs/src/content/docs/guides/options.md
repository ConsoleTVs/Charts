---
title: Options and helpers
description: Pass any option of the JavaScript library with options(), merge or overwrite them, and use the fluent helpers that write common options for you.
sidebar:
  order: 3
---

## `options()`

`options()` accepts the option API of the library you chose, in that library's own naming, so anything the library can
do is available. For example, with ECharts the tooltip is `tooltip.show`
([ECharts docs](https://echarts.apache.org/en/option.html#tooltip.show)):

```php
$chart->options([
    'tooltip' => ['show' => false],
]);
```

Options **merge** into the existing ones with `array_replace_recursive()`, so you can call `options()` several times and
the defaults the library class ships keep working. Lists merge by index: a shorter list does not remove trailing entries
of a longer one.

```php
$chart->options($newOptions);          // merge
$chart->options($newOptions, true);    // replace everything
$chart->reset();                       // the same as options([], true): removes the library defaults too
```

A Collection is accepted and converted to an array first.

:::caution[Option names follow the library]
The package does not translate options. Chart.js 4 wants `scales.y` and `plugins.legend`; the Chart.js 2 names
(`yAxes`, `legend`) used with 6.x are not understood by Chart.js 4. See the [upgrade guide](/upgrading/6x-to-8/#chartjs-2-to-4).
:::

## Fluent helpers

Every library ships helpers for the common options. They only call `options()` for you, return the chart, and chain:

```php
$chart->title('Sales')->displayLegend(false)->legendPosition('bottom');
$chart->dataset('Users', 'line', [1, 2, 3])->color('#4f46e5');
```

Names repeat across libraries (`title()`, `label()`, `displayLegend()`, `minimalist()`), but the arguments and the
options they write follow each library. The complete, generated list for each is on its page in
[Libraries](/libraries/overview/).

`minimalist(bool $display = true)` has the same meaning wherever it exists (Chart.js, ECharts, Highcharts):
`true` **hides** the legend and the axes.

## Options on a dataset

Datasets have the same `options()` and their own helpers; see [Datasets](/guides/datasets/#customize-one-dataset).

## Options that run JavaScript

Callbacks (tooltip formatters, click handlers) are JavaScript, not data. They need [`rawObject()`](/guides/raw-callbacks/),
which has security rules you should read.

## Options for the front end only

`options()` is merged and printed as JSON. For a chart passed to [Inertia](/integrations/inertia/) the resolved options
are in `toArray()['options']`, and callbacks are set in the front end component.
