---
title: Frappe Charts
description: Use Frappe Charts 1 with Charts 6.x - the CDN tags, chart types and helpers.
sidebar:
  order: 5
---

[Frappe Charts](https://frappe.io/charts) draws small, clean SVG charts. Charts 6.x targets **Frappe Charts 1.x**
(`window.frappe`); Frappe Charts 2 needs Charts 8.x.

| | |
| --- | --- |
| `make:chart` key | `frappe` |
| Chart class | `ConsoleTVs\Charts\Classes\Frappe\Chart` |
| License | MIT |

## Load the library

```html
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/frappe-charts@1/dist/frappe-charts.min.css">
<script src="https://cdn.jsdelivr.net/npm/frappe-charts@1/dist/frappe-charts.min.iife.js"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Frappe\Chart;
$chart->title('Sales')->spaceRatio(0.5);
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'bar', [10, 20, 30])->color('#3490DC');
```

## Dataset types

`line`, `bar`, `pie` and `percentage`. When one dataset is a `pie` or `percentage` the chart is that type, otherwise it is an
`axis-mixed` chart where each dataset is a `line` or a `bar`.

## Helpers

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `title(string $title)` | Sets the title printed above the chart (Frappe `title`), replacing any previous one. | `$chart->title('Sales');` |
| `spaceRatio(float $space = 0.75)` | Sets how much empty space separates the bars of an axis chart (Frappe `barOptions.spaceRatio`). | `$chart->spaceRatio(0.5);` |
| `stacked(bool $stacked)` | Stacks the bars of the datasets on top of each other (Frappe `barOptions.stacked`). | `$chart->stacked(true);` |
| `isNavigable(bool $value)` | Makes the chart navigable with the arrow keys, highlighting the active data point (Frappe `isNavigable`). | `$chart->isNavigable(true);` |
| `valuesOverPoints(bool $value)` | Prints the data values above the bars or dots of an axis chart (Frappe `valuesOverPoints`). | `$chart->valuesOverPoints(true);` |
| `hideDots(bool $value)` | Hides the dots drawn on every point of a line chart (Frappe `lineOptions.hideDots`). | `$chart->hideDots(true);` |
| `hideLine(bool $value)` | Intended to hide the line of line charts, but it currently writes `lineOptions.hideDots`, exactly like `hideDots()`, and not `hideLine`. | `$chart->hideLine(true);` |
| `heatline(bool $value)` | Colors the line with a gradient following the values (Frappe `lineOptions.heatline`). | `$chart->heatline(true);` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string $color)` | Sets the color of the dataset. | `$dataset->color('#3490DC');` |

<!-- /generated:helpers -->
