---
title: FusionCharts
description: Use FusionCharts 4 with Charts for Laravel - the CDN tags, combo and pie chart types, helpers, and the commercial license and watermark.
sidebar:
  order: 8
---

[FusionCharts](https://www.fusioncharts.com) is a commercial suite with a large catalog of chart types.

| | |
| --- | --- |
| `make:chart` key | `fusioncharts` |
| Chart class | `ConsoleTVs\Charts\Classes\Fusioncharts\Chart` |
| Supported major | FusionCharts 4 |
| License | **Commercial** |

:::caution[License]
FusionCharts renders with a **watermark** until you buy a license and apply it as FusionCharts documents. This package
neither bundles nor licenses it.
:::

## Load the library

The core and the charts module are separate files; add a theme file if you want one:

```html
<script src="https://cdn.fusioncharts.com/fusioncharts/latest/fusioncharts.js"></script>
<script src="https://cdn.fusioncharts.com/fusioncharts/latest/fusioncharts.charts.js"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Fusioncharts\Chart;
$chart->title('Sales')->subtitle('2026');
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'column2d', [10, 20, 30])->color('#3490DC');
```

## Dataset types

The chart type is the dataset type when it is one of `$keepType` (`pie2d` and `doughnut2d` by default), otherwise it is
`$comboType` (`mscombi2d`) and each dataset uses its type as `renderAs` (`column2d`, `line`, `area`). Change the public
properties to keep more types or to use another combination chart:

```php
$chart->keepType[] = 'pie3d';
$chart->comboType = 'mscombidy2d'; // a combination chart with a secondary axis
```

## Notes

- The options are the `dataSource.chart` object, the labels are the `categories` and the datasets are `dataset`.
- A chart left on the element by an earlier run is disposed before a new one is created.
- Moving from 6.x: no option changed; see [FusionCharts 3 to 4](/upgrading/6x-to-8/#fusioncharts-3-to-4).

## Helpers

These tables are generated from `src/Features/Fusioncharts` when the docs are built.

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `label(string $label)` | Sets the text printed next to the y axis (FusionCharts `yAxisName`). | `$chart->label('Revenue');` |
| `title(string $title, int $font_size = 16, string $color = '#3D4852', bool $bold = true, string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif")` | Sets the chart title and its font (FusionCharts `caption` and the `captionFont*` attributes). | `$chart->title('Sales');` |
| `subtitle(string $subtitle, int $font_size = 12, string $color = '#3D4852', bool $bold = true, string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif")` | Sets the chart subtitle and its font (FusionCharts `subCaption` and the `subCaptionFont*` attributes). | `$chart->subtitle('2024');` |
| `export(bool $export, bool $client = true)` | Shows or hides the FusionCharts export menu (`exportenabled`) and chooses where the export is generated (`exportatclient`). | `$chart->export(true);` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string\|array\|Collection $color)` | Sets the dataset color. | `$dataset->color(['#E3342F', '#3490DC']);` |

The script URL that `toArray()['cdn']` reports for this library: `https://cdn.jsdelivr.net/npm/fusioncharts@4/fusioncharts.js`.

<!-- /generated:helpers -->
