---
title: Introduction
description: What the Charts package is and what the 6.x maintenance line supports - PHP 8.2+, Laravel 11 to 13 and six JavaScript libraries.
sidebar:
  order: 1
---

Charts is a Laravel package that renders charts from PHP. You describe a chart (labels, datasets, options) in a PHP class
and print it in Blade; the package writes the HTML and JavaScript for one of the supported charting libraries and can
load the data over AJAX with a loading animation.

This is the **6.x** documentation, the maintenance line (security and bug fixes only). For new projects use
[8.x](/getting-started/introduction/); to move, follow [Upgrading from 6.x to 8.0](/upgrading/6x-to-8/).

## Why a Laravel library?

Charts are drawn in JavaScript, but the data usually comes from your database, and Laravel is the one that reads it. With
Charts the chart is a PHP object next to the query that feeds it, and you keep the full power of the JavaScript library:
`options()` takes the option API of the library, and the chart instance is stored in `window.<id>`.

## What is in 6.x

| | |
| --- | --- |
| Requirements | PHP 8.2 or newer, Laravel 11, 12 or 13 |
| Libraries | Chart.js 2.x (v2 option layout), ECharts 5, Highcharts 9 to 11, Frappe Charts 1, FusionCharts 3, C3 (deprecated) |
| Rendering | `container()` and `script()` |
| Data | Inline, or over AJAX with `load()` and `<id>_refresh()` |

The JavaScript libraries are **not bundled**: your page loads the one you use (see [Libraries](/v6/libraries/overview/)).

## Next steps

1. [Install the package](/v6/getting-started/installation/).
2. [Configure the default library](/v6/getting-started/configuration/).
3. [Draw your first chart](/v6/getting-started/quick-start/).
