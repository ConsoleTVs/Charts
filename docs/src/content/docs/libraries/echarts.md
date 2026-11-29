---
title: ECharts
description: Use Apache ECharts 6 with Charts for Laravel - the CDN tag, series types, the v5 theme, helpers and the new default theme.
sidebar:
  order: 3
---

[Apache ECharts](https://echarts.apache.org) is a powerful library with a very large option API, strong support for big
datasets and many series types.

| | |
| --- | --- |
| `make:chart` key | `echarts` |
| Chart class | `ConsoleTVs\Charts\Classes\Echarts\Chart` |
| Supported major | ECharts 6 |
| License | Apache-2.0 |

## Load the library

```html
<script src="https://cdn.jsdelivr.net/npm/echarts@6"></script>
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
([ECharts option reference](https://echarts.apache.org/en/option.html#series)). Datasets become the `series` option and
the labels become `xAxis.data`.

## Themes

ECharts 6 ships a redesigned default theme. To keep the ECharts 5 look, load the theme file and select it:

```html
<script src="https://cdn.jsdelivr.net/npm/echarts@6/theme/v5.js"></script>
```

```php
$chart->theme('v5');
```

`theme('default')` means no theme. `theme()` is the one helper that sets the public `$theme` property instead of writing
an option.

## Notes

- Give the container a [height](/guides/creating-charts/#size-and-loader): ECharts draws into a `div` and needs a size.
- Refreshing with fewer datasets removes the old series (`replaceMerge: ['series']`).
- The script disposes an instance already bound to the element before calling `echarts.init()`, so running it twice is safe.
- Moving from 6.x: see [ECharts 5 to 6](/upgrading/6x-to-8/#echarts-5-to-6).

## Helpers

These tables are generated from `src/Features/Echarts` when the docs are built.

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `displayLegend(bool $legend)` | Shows or hides the legend, the list of series names (ECharts `legend.show`). | `$chart->displayLegend(false);` |
| `tooltip(bool $tooltip)` | Shows or hides the tooltip that appears on hover (ECharts `tooltip.show`). | `$chart->tooltip(false);` |
| `label(string $label)` | Names the y axis, with the name centered along the axis (ECharts `yAxis.name` and `yAxis.nameLocation`). | `$chart->label('Revenue');` |
| `minimalist(bool $display = true)` | Strips the chart down to the bare plot: hides axes, legend, axis labels and grid lines, or brings them back. | `$chart->minimalist();` |
| `displayAxes(bool $display)` | Shows or hides both axes, with their lines and ticks (ECharts `show`, `axisLine.show` and `axisTick.show` on `xAxis` and `yAxis`). | `$chart->displayAxes(false);` |
| `export(bool $export = true, string $title = ' ')` | Shows or hides the ECharts toolbox with its "save as image" button (`toolbox.show`). | `$chart->export();` |
| `title(string $title, int $font_size = 14, string $color = '#666', bool $bold = true, string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif")` | Sets the chart title and its text style (ECharts `title`). | `$chart->title('Sales');` |
| `theme(string $theme)` | Sets the ECharts theme name passed to `echarts.init()`. | `$chart->theme('dark');` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string\|array\|Collection $color)` | Sets the series color (ECharts series `color`). | `$dataset->color('#3490DC');` |

The script URL that `toArray()['cdn']` reports for this library: `https://cdn.jsdelivr.net/npm/echarts@6/dist/echarts.min.js`.

<!-- /generated:helpers -->
