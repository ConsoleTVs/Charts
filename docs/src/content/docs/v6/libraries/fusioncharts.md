---
title: FusionCharts
description: Use FusionCharts 3 with Charts 6.x - the CDN tags, combo and pie chart types, helpers and the commercial license.
sidebar:
  order: 6
---

[FusionCharts](https://www.fusioncharts.com) is a commercial suite with a large catalog of chart types. Charts 6.x targets
**FusionCharts 3.x**; FusionCharts 4 needs Charts 8.x.

| | |
| --- | --- |
| `make:chart` key | `fusioncharts` |
| Chart class | `ConsoleTVs\Charts\Classes\Fusioncharts\Chart` |
| License | **Commercial**: FusionCharts renders with a watermark until you apply a license |

## Load the library

```html
<script src="https://cdn.jsdelivr.net/npm/fusioncharts@3/fusioncharts.js"></script>
<script src="https://cdn.jsdelivr.net/npm/fusioncharts@3/fusioncharts.charts.js"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Fusioncharts\Chart;
$chart->title('Sales')->subtitle('2024');
$chart->labels(['Jan', 'Feb', 'Mar']);
$chart->dataset('Users', 'column2d', [10, 20, 30])->color('#3490DC');
```

## Dataset types

The chart type is the dataset type when it is one of `$keepType` (`pie2d`, `doughnut2d`), otherwise it is `$comboType`
(`mscombi2d`) and each dataset uses its type as `renderAs` (`column2d`, `line`, `area`).

## Helpers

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
| `color($color)` | Sets the dataset color. | `$dataset->color(['#E3342F', '#3490DC']);` |

<!-- /generated:helpers -->
