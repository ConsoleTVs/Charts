---
title: Chart.js
description: Use Chart.js 2 with Charts 6.x - the CDN tag, chart types and the helpers for titles, legends, axes and datasets.
sidebar:
  order: 2
---

[Chart.js](https://www.chartjs.org) draws on a `<canvas>`. Charts 6.x targets **Chart.js 2.x** and its option layout
(`xAxes`, `yAxes`, `legend`, `tooltips`, `lineTension`). Chart.js 3 and 4 need Charts 8.x.

| | |
| --- | --- |
| `make:chart` key | `chartjs` |
| Chart class | `ConsoleTVs\Charts\Classes\Chartjs\Chart` |
| License | MIT |

## Load the library

```html
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Chartjs\Chart;
$chart->title('Sales')->displayLegend(false);
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'line', [10, 20, 30])->color('#3490DC');
```

## Dataset types

Chart.js 2 types: `line`, `bar`, `horizontalBar`, `pie`, `doughnut`, `radar`, `polarArea`, `bubble`, `scatter`
([Chart.js 2 docs](https://www.chartjs.org/docs/2.9.4/charts/)). The constructor sets `maintainAspectRatio: false` and a y
axis that begins at zero, so give the chart a `height()`.

## Helpers

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `minimalist(bool $display)` | Hides or restores the legend and the axes at once, for sparkline like charts. | `$chart->minimalist(true);` |
| `displayLegend(bool $legend)` | Shows or hides the legend, the list of dataset labels (Chart.js `legend.display`). | `$chart->displayLegend(false);` |
| `legendPosition(string $position)` | Sets the legend position (Chart.js v2 `legend.position`). | `$chart->legendPosition('bottom');` |
| `displayAxes(bool $axes, bool $strict = false)` | Shows or hides the axes. | `$chart->displayAxes(false);` |
| `barWidth(float $width)` | Sets the width of the bars as a fraction of the available space (Chart.js `barPercentage` on the first x axis). | `$chart->barWidth(0.5);` |
| `title(string $title, int $font_size = 14, string $color = '#666', string $font_weight = 'bold', string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif")` | Sets the chart title (Chart.js `title`) and makes it visible. | `$chart->title('Sales');` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color($color)` | Sets the line or border color (Chart.js `borderColor`). | `$dataset->color('#3490DC');` |
| `backgroundColor($color)` | Sets the fill color (Chart.js `backgroundColor`): the area under a line, or the body of bars and pie slices. | `$dataset->backgroundColor('rgba(52, 144, 220, 0.2)');` |
| `fill(bool $filled)` | Fills or empties the area below a line (Chart.js `fill`). | `$dataset->fill(false);` |
| `lineTension(float $tension)` | Sets how curved a line is between two points (Chart.js `lineTension`). | `$dataset->lineTension(0);` |
| `dashed(array $dashed = [5])` | Draws the line dashed instead of solid, using the given dash and gap lengths (Chart.js `borderDash`). | `$dataset->dashed();` |
| `label($label)` | Sets the dataset label (Chart.js `label`). | `$dataset->label('Active users');` |

<!-- /generated:helpers -->
