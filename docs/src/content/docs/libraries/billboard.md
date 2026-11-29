---
title: Billboard.js
description: Use Billboard.js 4 with Charts for Laravel - the maintained successor of C3, with its CDN tags, chart types, helpers and a C3 migration pointer.
sidebar:
  order: 6
---

[Billboard.js](https://naver.github.io/billboard.js) is the maintained fork of C3 with the same style of API, built on
D3. It replaces the C3 library that 8.x no longer supports.

| | |
| --- | --- |
| `make:chart` key | `billboard` |
| Chart class | `ConsoleTVs\Charts\Classes\Billboard\Chart` |
| Supported major | Billboard.js 4 |
| License | MIT |

## Load the library

Load the stylesheet and the bundle that includes D3:

```html
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/billboard.js@4/dist/billboard.min.css">
<script src="https://cdn.jsdelivr.net/npm/billboard.js@4/dist/billboard.pkgd.min.js"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Billboard\Chart;
$chart->title('Sales')->label('Revenue');
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'bar', [10, 20, 30])->color('#3490DC');
```

## Dataset types

The types of Billboard.js: `line`, `spline`, `bar`, `area`, `pie`, `donut`, `gauge` and more
([Billboard.js examples](https://naver.github.io/billboard.js/demo/)). Datasets become `data.columns` and `data.types`.

## Notes

- The labels become `axis.x.categories` on a category axis. Options are the `bb.generate()` options; do **not** set
  `data` or `bindto` through them, because the script owns both.
- Coming from C3? The [migration table](/upgrading/6x-to-8/#migrating-from-c3) lists the renamed helpers.
- A chart left on the element by an earlier run is destroyed before a new one is created.

## Helpers

These tables are generated from `src/Features/Billboard` when the docs are built.

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `title(string $title)` | Sets the chart title (Billboard.js `title.text`), drawn above the plot. | `$chart->title('Sales');` |
| `displayLegend(bool $legend)` | Shows or hides the legend, the list of series names (Billboard.js `legend.show`). | `$chart->displayLegend(false);` |
| `legendPosition(string $position)` | Moves the legend around the plot area, using the Billboard.js `legend.position` option. | `$chart->legendPosition('right');` |
| `tooltip(bool $tooltip)` | Shows or hides the tooltip that appears on hover (Billboard.js `tooltip.show`). | `$chart->tooltip(false);` |
| `displayAxes(bool $axes)` | Shows or hides both axes, with their ticks and labels (Billboard.js `axis.x.show` and `axis.y.show`). | `$chart->displayAxes(false);` |
| `label(string $label)` | Names the y axis, with the name drawn outside the axis, centered (Billboard.js `axis.y.label`). | `$chart->label('Revenue');` |
| `colors(array\|Collection $colors)` | Sets the color palette used for series (or slices) without their own `ConsoleTVs\Charts\Features\Billboard\Dataset::color()` (Billboard.js `color.pattern`). | `$chart->colors(['#3490DC', '#E3342F', '#38C172']);` |
| `donut(string $title)` | Sets the text shown in the hole of `donut` series (Billboard.js `donut.title`). | `$chart->donut('Visits');` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string\|array\|Collection $color)` | Sets the series color (Billboard.js `data.colors`). | `$dataset->color('#3490DC');` |
| `axis(string $axis)` | Plots the series against the left (`y`) or the right (`y2`) value axis (Billboard.js `data.axes`). | `$dataset->axis('y2');` |

The script URL that `toArray()['cdn']` reports for this library: `https://cdn.jsdelivr.net/npm/billboard.js@4/dist/billboard.pkgd.min.js`.

<!-- /generated:helpers -->
