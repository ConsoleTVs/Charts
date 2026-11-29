---
title: Supported libraries
description: The JavaScript charting libraries Charts 6.x supports, the major versions it targets, their licenses and make:chart keys.
sidebar:
  order: 1
---

Charts 6.x renders with one of six libraries. You choose when you generate the chart class (`php artisan make:chart Name <key>`)
or by extending the base chart of the library. The package never bundles the library: your page loads it before the chart
script.

| Library | `make:chart` key | Targets | License |
| --- | --- | --- | --- |
| [Chart.js](/v6/libraries/chartjs/) | `chartjs` | 2.x (v2 option layout: `xAxes`, `yAxes`, `legend`) | MIT |
| [ECharts](/v6/libraries/echarts/) | `echarts` | 5.x | Apache-2.0 |
| [Highcharts](/v6/libraries/highcharts/) | `highcharts` | 9 to 11 | Commercial (free for non-commercial use) |
| [Frappe Charts](/v6/libraries/frappe/) | `frappe` | 1.x | MIT |
| [FusionCharts](/v6/libraries/fusioncharts/) | `fusioncharts` | 3.x | Commercial |
| [C3](/v6/libraries/c3/) (deprecated) | `c3` | 0.7 with D3 5 | MIT |

The package itself is MIT. The licenses above are the libraries' own: check that yours covers your use.

:::note
Only the basic charts (`line`, `area`, `bar`, `pie`) are covered by the tests of every library. 8.x tests every library
against the real, current major in a browser: see [8.x](/libraries/overview/) and the
[upgrade guide](/upgrading/6x-to-8/#javascript-library-upgrades).
:::

Dataset types are always the library's own names. Everything else, `labels()`, `dataset()`, `options()`, `load()` and
rendering, is the same in all of them.
