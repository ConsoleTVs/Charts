---
title: Chart.js
description: Use Chart.js 4 with Charts for Laravel - the CDN tag, chart types, helpers for titles, legends, axes and datasets, and the 4.x option layout.
sidebar:
  order: 2
---

[Chart.js](https://www.chartjs.org) is the most widely used JavaScript charting library, drawn on a `<canvas>`.

| | |
| --- | --- |
| `make:chart` key | `chartjs` |
| Chart class | `ConsoleTVs\Charts\Classes\Chartjs\Chart` |
| Supported major | Chart.js 4 (the option layout of 3 and 4: `scales.x`, `scales.y`, `plugins.legend`, `plugins.title`) |
| License | MIT |

## Load the library

```html
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Chartjs\Chart;
$chart->title('Sales')->displayLegend(false);
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'line', [10, 20, 30])->color('#3490DC');
```

## Dataset types

Every Chart.js type: `line`, `bar`, `pie`, `doughnut`, `radar`, `polarArea`, `scatter`, `bubble`
([Chart.js chart types](https://www.chartjs.org/docs/latest/charts/)). Mix `line` and `bar` datasets in one chart. For
horizontal bars use `bar` with `$chart->horizontal()`.

## Notes

- The constructor sets `maintainAspectRatio: false` and a y axis that begins at zero, so give the chart a
  [height](/guides/creating-charts/#size-and-loader).
- Chart.js 2 option names (`xAxes`, `legend`, `lineTension`) are not understood. Coming from 6.x? Read
  [Chart.js 2 to 4](/upgrading/6x-to-8/#chartjs-2-to-4).
- Running the script twice (Turbo, Livewire) is safe: an existing chart on the canvas is destroyed first.
- `plugins()` registers Chart.js plugins by the name of a JavaScript variable; see the [chart API](/guides/creating-charts/#chart-api).

## Helpers

These tables are generated from `src/Features/Chartjs` when the docs are built, so they always match the code. Every
method has a full docblock with an example in the source.

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `minimalist(bool $display = true)` | Hides or restores the legend and the axes at once, for sparkline like charts. | `$chart->minimalist();` |
| `displayLegend(bool $legend)` | Shows or hides the legend, the list of dataset labels (Chart.js `plugins.legend.display`). | `$chart->displayLegend(false);` |
| `legendPosition(string $position)` | Sets the legend position (Chart.js `plugins.legend.position`). | `$chart->legendPosition('bottom');` |
| `displayAxes(bool $axes, bool $strict = false)` | Shows or hides the axes. | `$chart->displayAxes(false);` |
| `barWidth(float $width)` | Sets the width of the bars as a fraction of the available space. | `$chart->barWidth(0.5);` |
| `horizontal(bool $horizontal = true)` | Draws bar charts horizontally by making the y axis the index axis (Chart.js `indexAxis: 'y'`). | `$chart->horizontal();` |
| `title(string $title, int $font_size = 14, string $color = '#666', string $font_weight = 'bold', string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif")` | Sets the chart title (Chart.js `plugins.title`) and makes it visible. | `$chart->title('Sales');` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string\|array\|Collection $color)` | Sets the line or border color (Chart.js `borderColor`). | `$dataset->color('#3490DC');` |
| `backgroundColor(string\|array\|Collection $color)` | Sets the fill color (Chart.js `backgroundColor`): the area under a line, or the body of bars and pie slices. | `$dataset->backgroundColor('rgba(52, 144, 220, 0.2)');` |
| `fill(bool $filled)` | Fills or empties the area below a line (Chart.js `fill`). | `$dataset->fill(false);` |
| `lineTension(float $tension)` | Sets how curved a line is between two points (Chart.js `tension`, called `lineTension` before Chart.js 3; the method keeps its name). | `$dataset->lineTension(0);` |
| `dashed(array $dashed = [5])` | Draws the line dashed instead of solid, using the given dash and gap lengths (Chart.js `borderDash`). | `$dataset->dashed();` |
| `label(string $label)` | Sets the dataset label (Chart.js `label`). | `$dataset->label('Active users');` |

The script URL that `toArray()['cdn']` reports for this library: `https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js`.

<!-- /generated:helpers -->
