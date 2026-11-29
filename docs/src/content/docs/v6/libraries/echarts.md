---
title: ECharts
description: Use Apache ECharts 5 with Charts 6.x - the CDN tag, series types and helpers.
sidebar:
  order: 3
---

[Apache ECharts](https://echarts.apache.org) has a very large option API and strong support for big datasets. Charts 6.x
targets **ECharts 5.x**; ECharts 6 needs Charts 8.x.

| | |
| --- | --- |
| `make:chart` key | `echarts` |
| Chart class | `ConsoleTVs\Charts\Classes\Echarts\Chart` |
| License | Apache-2.0 |

## Load the library

```html
<script src="https://cdn.jsdelivr.net/npm/echarts@5/dist/echarts.min.js"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Echarts\Chart;
$chart->theme('dark')->title('Sales');
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'bar', [10, 20, 30])->color('#3490DC');
```

## Dataset types

The series types of ECharts: `line`, `bar`, `pie`, `scatter`, `radar` and more
([ECharts option reference](https://echarts.apache.org/en/option.html#series)). Datasets become the `series` option and the
labels become `xAxis.data`. Give the chart a `height()`: ECharts draws into a `div` and needs a size.

## Helpers

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `displayLegend(bool $legend)` | Shows or hides the legend, the list of series names (ECharts `legend.show`). | `$chart->displayLegend(false);` |
| `tooltip(bool $tooltip)` | Shows or hides the tooltip that appears on hover (ECharts `tooltip.show`). | `$chart->tooltip(false);` |
| `label(string $label)` | Names the y axis, with the name centered along the axis (ECharts `yAxis.name` and `yAxis.nameLocation`). | `$chart->label('Revenue');` |
| `minimalist(bool $minimalist = true)` | Strips the chart down to the bare plot: hides axes, legend, axis labels and grid lines, or brings them back. | `$chart->minimalist();` |
| `displayAxes(bool $display)` | Shows or hides both axes, with their lines and ticks (ECharts `show`, `axisLine.show` and `axisTick.show` on `xAxis` and `yAxis`). | `$chart->displayAxes(false);` |
| `export(bool $export = true, string $title = ' ')` | Adds the ECharts toolbox with a "save as image" button. | `$chart->export();` |
| `title(string $title, int $font_size = 14, string $color = '#666', bool $bold = true, string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif")` | Sets the chart title and its text style (ECharts `title`). | `$chart->title('Sales');` |
| `theme(string $theme)` | Sets the ECharts theme name passed to `echarts.init()`. | `$chart->theme('dark');` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color($color)` | Sets the series color (ECharts series `color`). | `$dataset->color('#3490DC');` |

<!-- /generated:helpers -->
