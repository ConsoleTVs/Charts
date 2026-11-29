---
title: Highcharts
description: Use Highcharts 9 to 11 with Charts 6.x - the CDN tag, series types, helpers and the commercial license.
sidebar:
  order: 4
---

[Highcharts](https://www.highcharts.com) has a huge chart catalog and strong support for large datasets. Charts 6.x targets
**Highcharts 9 to 11**; Highcharts 13 needs Charts 8.x.

| | |
| --- | --- |
| `make:chart` key | `highcharts` |
| Chart class | `ConsoleTVs\Charts\Classes\Highcharts\Chart` |
| License | **Commercial**, free for non-commercial use only |

:::caution[License]
Every use that is not non-commercial needs your own license from [highcharts.com](https://www.highcharts.com/license). This
package neither bundles nor licenses Highcharts.
:::

## Load the library

```html
<script src="https://code.highcharts.com/11/highcharts.js"></script>
```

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

## Helpers

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `displayAxes(bool $axes)` | Shows or hides both axes (Highcharts `visible` on `xAxis` and `yAxis`). | `$chart->displayAxes(false);` |
| `displayLegend(bool $legend)` | Shows or hides the legend, the list of series names (Highcharts `legend.enabled`). | `$chart->displayLegend(false);` |
| `labelsRotation(float $angle)` | Rotates the category labels of the x axis, useful when long labels overlap (Highcharts `xAxis.labels.rotation`). | `$chart->labelsRotation(-45);` |
| `minimalist(bool $display = false)` | Hides or restores the legend and the axes at once. | `$chart->minimalist(true);` |
| `label(string $label)` | Sets the text printed next to the y axis (Highcharts `yAxis.title.text`). | `$chart->label('Revenue');` |
| `title(string $title)` | Sets the chart title (Highcharts `title.text`), replacing the empty title the constructor installs. | `$chart->title('Sales');` |
| `doughnut(int $size = 50)` | Turns pie series into doughnuts by cutting out the center (Highcharts `plotOptions.pie.innerSize`). | `$chart->doughnut();` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color($color)` | Sets the dataset color. | `$dataset->color('#3490DC');` |

<!-- /generated:helpers -->
