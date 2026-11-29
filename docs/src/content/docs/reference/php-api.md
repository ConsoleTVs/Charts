---
title: PHP API reference
description: Namespaces, public properties, the class map of Charts 8.x and where to find the docblocks and examples of every public method.
sidebar:
  order: 1
---

The source is the reference: every class, trait, method, property and constant in `src/` has a docblock, and every public
method and property has an `Example:` section. This page is the map.

## Classes

| Class | Role |
| --- | --- |
| `ConsoleTVs\Charts\Classes\BaseChart` | The chart: labels, datasets, options, rendering, API payloads, `toArray()`. All state and fluent setters live here. |
| `ConsoleTVs\Charts\Classes\DatasetClass` | The dataset: `values()`, `type()`, `options()`, `format()`. |
| `ConsoleTVs\Charts\Classes\<Lib>\Chart`, `...\Dataset` | The library subclasses with default options and `format*()` output. `<Lib>` is `Apexcharts`, `Billboard`, `Chartjs`, `Echarts`, `Frappe`, `Fusioncharts`, `Highcharts` or `Lightweightcharts`. |
| `ConsoleTVs\Charts\Features\<Lib>\Chart`, `...\Dataset` | Traits with the fluent helpers of a library (`title()`, `color()`, ...). Each only calls `options()`. |
| `ConsoleTVs\Charts\Components\Chart` | The `<x-charts::chart>` Blade component. |
| `ConsoleTVs\Charts\Support\Raw`, `Json` | `Raw` marks verbatim JavaScript; `Json::encode()` is the only JSON encoder to use for page output. |
| `ConsoleTVs\Charts\Commands\ChartsCommand` | `php artisan make:chart`. |

Views live in `src/Views` under the `charts` namespace: `charts::<lib>.container`, `charts::<lib>.script`,
`charts::init`, `charts::loader`, `charts::livewire` and `charts::components.chart`.

## Public properties are API

These can be read and assigned, and are covered by the backward compatibility rules: `id`, `datasets`, `labels`, `options`,
`plugins`, `pluginsViews`, `container`, `script`, `type`, `api_url`, `loader`, `loaderColor`, `height`, `width`,
`scriptAttributes`, and library ones such as `theme` (ECharts), `keepType` and `comboType` (FusionCharts),
`default_colors` and `special_datasets` (Frappe). They are natively typed in 8.x: a class that redeclares one must use the
same type (see [Typing](/upgrading/6x-to-8/#typing)).

## Methods of `BaseChart`

See [Creating charts](/guides/creating-charts/#chart-api) for the table of the common ones. The rest:

| Method | Description |
| --- | --- |
| `formatType()`, `formatLabels()`, `formatOptions()`, `formatPlugins()`, `formatDatasets()`, `formatContainerOptions()` | The strings the views print. `formatType()` throws a `LogicException` when there is no type and no dataset. |
| `api()`, `apiWithLabels()` | JSON for an endpoint. `api()` is an alias of `formatDatasets()`. |
| `updatePayload()` | `{id, labels, datasets}` for live updates. Throws a `LogicException` for raw values. |
| `toArray()`, `jsonSerialize()` | The plain structure (library, type, id, labels, datasets, options, height, width, cdn). Throws for raw values. |
| `jsonEncodeForScript(mixed $value)` | Encodes a value with the script safe flags. |
| `displayScriptAttributes()` | The attributes of the `<script>` tag as a string. |

## Artisan

```bash
php artisan make:chart {Name} {Library?}
```

Creates `app/Charts/{Name}.php`. See [Creating charts](/guides/creating-charts/#generate-a-chart-class).

## Backward compatibility

The package is a dependency of many applications and treats its API as stable: no breaking change outside a major version
(method signatures, default options, rendered HTML and JavaScript, JavaScript global names, view names and paths). The
exception was 8.0.0; every break is in the [upgrade guide](/upgrading/6x-to-8/). See
[Versions and support](/project/versions/) for the policy.
