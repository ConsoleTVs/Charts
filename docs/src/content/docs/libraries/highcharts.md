---
title: Highcharts
description: Use Highcharts 13 with Charts for Laravel - the CDN tag, series types, commercial license notes, helpers and the accessibility module.
sidebar:
  order: 4
---

[Highcharts](https://www.highcharts.com) has a huge chart catalog and strong support for large datasets.

| | |
| --- | --- |
| `make:chart` key | `highcharts` |
| Chart class | `ConsoleTVs\Charts\Classes\Highcharts\Chart` |
| Supported major | Highcharts 13 |
| License | **Commercial**. Free for non-commercial use only |

:::caution[License]
Highcharts is commercial software. Every use that is not non-commercial needs your own license from
[highcharts.com](https://www.highcharts.com/license). This package neither bundles nor licenses it.
:::

## Load the library

```html
<script src="https://code.highcharts.com/13/highcharts.js"></script>
<!-- optional, silences the accessibility warning in the console -->
<script src="https://code.highcharts.com/13/modules/accessibility.js"></script>
```

Other Highcharts modules (`exporting`, `data`, ...) are loaded the same way, before the chart script.

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Highcharts\Chart;
$chart->title('Sales')->label('Revenue');
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'column', [10, 20, 30])->color('#3490DC');
```

## Dataset types

The series types of Highcharts: `line`, `spline`, `area`, `column`, `bar`, `pie` and more
([Highcharts chart types](https://www.highcharts.com/docs/chart-and-series-types/chart-types)). Datasets become the
`series` option and the labels become `xAxis.categories`.

## Notes

- The options the helpers write are unchanged in Highcharts 13. Highcharts itself redesigned gauge and polar pane
  defaults and requires `modules/data-sorting.js` for `dataSorting`; see the
  [Highcharts changelog](https://changelog.highcharts.com/).
- Refreshing with fewer datasets removes the old series.
- A chart left by an earlier run of the script is destroyed before a new one is created.
- `minimalist()` hides the legend and axes with `true` (the default), like in Chart.js and ECharts.

## Helpers

These tables are generated from `src/Features/Highcharts` when the docs are built.

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `displayAxes(bool $axes)` | Shows or hides both axes (Highcharts `visible` on `xAxis` and `yAxis`). | `$chart->displayAxes(false);` |
| `displayLegend(bool $legend)` | Shows or hides the legend, the list of series names (Highcharts `legend.enabled`). | `$chart->displayLegend(false);` |
| `labelsRotation(float $angle)` | Rotates the category labels of the x axis, useful when long labels overlap (Highcharts `xAxis.labels.rotation`). | `$chart->labelsRotation(-45);` |
| `minimalist(bool $display = true)` | Hides or restores the legend and the axes at once. | `$chart->minimalist();` |
| `label(string $label)` | Sets the text printed next to the y axis (Highcharts `yAxis.title.text`). | `$chart->label('Revenue');` |
| `title(string $title)` | Sets the chart title (Highcharts `title.text`), replacing the empty title the constructor installs. | `$chart->title('Sales');` |
| `doughnut(int $size = 50)` | Turns pie series into doughnuts by cutting out the center (Highcharts `plotOptions.pie.innerSize`). | `$chart->doughnut();` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string\|array\|Collection $color)` | Sets the dataset color. | `$dataset->color('#3490DC');` |

The script URL that `toArray()['cdn']` reports for this library: `https://cdn.jsdelivr.net/npm/highcharts@13/highcharts.js`.

<!-- /generated:helpers -->
