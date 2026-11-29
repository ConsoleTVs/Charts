---
title: Frappe Charts
description: Use Frappe Charts 2 with Charts for Laravel - the CDN tags, the window global, chart types and helpers for simple, clean charts.
sidebar:
  order: 7
---

[Frappe Charts](https://frappe.io/charts) draws small, clean SVG charts with little code.

| | |
| --- | --- |
| `make:chart` key | `frappe` |
| Chart class | `ConsoleTVs\Charts\Classes\Frappe\Chart` |
| Supported major | Frappe Charts 2 |
| License | MIT |

## Load the library

The stylesheet is separate from the script:

```html
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/frappe-charts@2/dist/frappe-charts.min.css">
<script src="https://cdn.jsdelivr.net/npm/frappe-charts@2/dist/frappe-charts.umd.js"></script>
```

The 2.x browser build exposes `window['frappe-charts']`. The `window.frappe` global of Frappe Charts 1 no longer exists, so
update your own JavaScript if it used it.

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Frappe\Chart;
$chart->title('Sales')->spaceRatio(0.5);
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'bar', [10, 20, 30])->color('#3490DC');
```

## Dataset types

`line`, `bar`, `pie` and `percentage`. When one dataset is a `pie` or `percentage` the chart is that type, otherwise it is
an `axis-mixed` chart where each dataset is a `line` or a `bar`. Colors come from the datasets' `color()` and from the
chart level `$default_colors`.

## Notes

- `hideDots()` writes `lineOptions.showDots` (inverted): `hideDots(true)` hides the dots.
- The package sets `spaceRatio` 0.75 like 6.x; call `spaceRatio(0.5)` for the Frappe Charts 2 default look.
- Frappe Charts 2 has no destroy call; the chart is replaced by drawing again into the same element.
- Moving from 6.x: see [Frappe Charts 1 to 2](/upgrading/6x-to-8/#frappe-charts-1-to-2).

## Helpers

These tables are generated from `src/Features/Frappe` when the docs are built.

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `title(string $title)` | Sets the title printed above the chart (Frappe `title`), replacing any previous one. | `$chart->title('Sales');` |
| `spaceRatio(float $space = 0.75)` | Sets how much empty space separates the bars of an axis chart (Frappe `barOptions.spaceRatio`). | `$chart->spaceRatio(0.5);` |
| `stacked(bool $stacked)` | Stacks the bars of the datasets on top of each other (Frappe `barOptions.stacked`). | `$chart->stacked(true);` |
| `isNavigable(bool $value)` | Makes the chart navigable with the arrow keys, highlighting the active data point (Frappe `isNavigable`). | `$chart->isNavigable(true);` |
| `valuesOverPoints(bool $value)` | Prints the data values above the bars or dots of an axis chart (Frappe `valuesOverPoints`). | `$chart->valuesOverPoints(true);` |
| `hideDots(bool $value)` | Hides the dots drawn on every point of a line chart. | `$chart->hideDots(true);` |
| `hideLine(bool $value)` | Hides the line of line charts and keeps only the dots (Frappe `lineOptions.hideLine`). | `$chart->hideLine(true);` |
| `heatline(bool $value)` | Colors the line with a gradient following the values (Frappe `lineOptions.heatline`). | `$chart->heatline(true);` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string $color)` | Sets the color of the dataset. | `$dataset->color('#3490DC');` |

The script URL that `toArray()['cdn']` reports for this library: `https://cdn.jsdelivr.net/npm/frappe-charts@2/dist/frappe-charts.umd.js`.

<!-- /generated:helpers -->
