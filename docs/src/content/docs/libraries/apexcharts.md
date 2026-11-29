---
title: ApexCharts
description: Use ApexCharts 8 with Charts for Laravel - the CDN tag, mixed series types, circular charts, helpers and the dual license you must check.
sidebar:
  order: 5
---

[ApexCharts](https://apexcharts.com) draws modern SVG charts and mixes series types (columns with lines) in one chart.

| | |
| --- | --- |
| `make:chart` key | `apexcharts` |
| Chart class | `ConsoleTVs\Charts\Classes\Apexcharts\Chart` |
| Supported major | ApexCharts 8 |
| License | **Dual licensed**, not MIT |

:::caution[License]
The free Community license covers individuals, non-profits, educators and organizations whose annual revenue, operating
budget or funding is **under USD 2 million**. Any larger organization needs a paid commercial license from
[apexcharts.com](https://apexcharts.com), and redistributing it inside a product needs the OEM license. This package
neither bundles nor licenses ApexCharts: check that you qualify before you load it.
:::

## Load the library

```html
<script src="https://cdn.jsdelivr.net/npm/apexcharts@8/dist/apexcharts.min.js"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Apexcharts\Chart;
$chart->title('Sales')->curve('smooth');
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'column', [10, 20, 30])->color('#3490DC');
$chart->dataset('Trend', 'line', [12, 18, 28]);   // a different type per series
```

## Dataset types

Every series keeps its own `type` (`line`, `area`, `column`, ...), so one chart can mix them. The circular types `pie`,
`donut`, `radialBar` and `polarArea` draw only the first dataset, and the labels become the slice labels. The chart type
is `type()` when you set it, else the type of the first dataset if it is circular, else `line`.

## Notes

- `column` and `bar` both draw vertical bars in a mixed chart. For horizontal bars call `type('bar')` and `horizontal()`.
- ApexCharts 8 turns the category axis of every non bar chart into a numeric one and keeps the labels in the axis label
  formatter, so only bar charts keep the labels in the resolved `xaxis.categories`.
- A chart left on the element by an earlier run of the script is destroyed before a new one is created.

## Helpers

These tables are generated from `src/Features/Apexcharts` when the docs are built.

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `title(string $title)` | Sets the chart title, drawn above the plot, with the ApexCharts `title.text` option; an empty string draws no title. | `$chart->title('Sales');` |
| `displayLegend(bool $legend)` | Shows or hides the legend, the list of series names (ApexCharts `legend.show`). | `$chart->displayLegend(false);` |
| `legendPosition(string $position)` | Moves the legend around the plot area, using the ApexCharts `legend.position` option. | `$chart->legendPosition('right');` |
| `displayAxes(bool $axes)` | Shows or hides both axes with their labels, lines and ticks (ApexCharts `xaxis.labels`, `xaxis.axisBorder`, `xaxis.axisTicks` and `yaxis.show`). | `$chart->displayAxes(false);` |
| `label(string $label)` | Names the y axis with a title drawn beside it, using the ApexCharts `yaxis.title.text` option of the default single y axis. | `$chart->label('Revenue');` |
| `stacked(bool $stacked)` | Stacks the series of `bar`, `column` and `area` charts (ApexCharts `chart.stacked`). | `$chart->stacked(true);` |
| `horizontal(bool $horizontal = true)` | Draws bar series horizontally (ApexCharts `plotOptions.bar.horizontal`). | `$chart->type('bar')->horizontal(true);` |
| `toolbar(bool $toolbar)` | Shows or hides the toolbar with the zoom, pan and download buttons (ApexCharts `chart.toolbar.show`). | `$chart->toolbar(false);` |
| `curve(string $curve)` | Sets how `line` and `area` series are drawn between points (ApexCharts `stroke.curve`). | `$chart->curve('smooth');` |
| `colors(array\|Collection $colors)` | Sets the color palette, used in order for series, or for the slices of circular charts (ApexCharts `colors`). | `$chart->colors(['#3490DC', '#E3342F', '#38C172']);` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string $color)` | Sets the series color (ApexCharts series `color`), overriding the chart palette for this series. | `$dataset->color('#3490DC');` |

The script URL that `toArray()['cdn']` reports for this library: `https://cdn.jsdelivr.net/npm/apexcharts@8/dist/apexcharts.min.js`.

<!-- /generated:helpers -->
