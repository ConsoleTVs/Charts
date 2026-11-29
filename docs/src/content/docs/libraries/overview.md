---
title: Choosing a library
description: The eight JavaScript charting libraries Charts 8.x supports, their supported major versions, licenses, make:chart keys and how to load them.
sidebar:
  order: 1
---

Charts renders with one of eight libraries, each at its **latest major**. You choose when you generate the chart class
(`php artisan make:chart Name <key>`) or by extending the base chart of the library. The package never bundles the
library: your page loads it before the chart script.

| Library | `make:chart` key | Version | License |
| --- | --- | --- | --- |
| [Chart.js](/libraries/chartjs/) | `chartjs` | 4 | MIT |
| [ECharts](/libraries/echarts/) | `echarts` | 6 | Apache-2.0 |
| [Highcharts](/libraries/highcharts/) | `highcharts` | 13 | Commercial (free for non-commercial use) |
| [ApexCharts](/libraries/apexcharts/) | `apexcharts` | 8 | Dual: free under USD 2M annual revenue, otherwise commercial |
| [Billboard.js](/libraries/billboard/) | `billboard` | 4 | MIT |
| [Frappe Charts](/libraries/frappe/) | `frappe` | 2 | MIT |
| [FusionCharts](/libraries/fusioncharts/) | `fusioncharts` | 4 | Commercial |
| [Lightweight Charts](/libraries/lightweightcharts/) | `lightweightcharts` | 5 | Apache-2.0, attribution to TradingView required |

The package itself is MIT. The licenses above are the libraries' own: **check that yours covers your use**. This package
neither bundles nor licenses any of them.

:::caution[Licenses that need your attention]
Highcharts and FusionCharts are commercial. ApexCharts is free only for individuals, non-profits, educators and
organizations under USD 2 million in annual revenue, operating budget or funding. Lightweight Charts requires visible
TradingView attribution, which is why the logo in the corner of the chart is on by default and has no helper to switch it
off. Details are on each page.
:::

## Which one?

| You want | Look at |
| --- | --- |
| The most common choice, small and simple | Chart.js |
| Rich charts, many series types, large data | ECharts or Highcharts |
| Mixed bar/line series with modern defaults | ApexCharts |
| A maintained successor of C3 | Billboard.js |
| Small, clean charts without much code | Frappe Charts |
| Financial and time series (candlesticks) | Lightweight Charts |
| A commercial suite with a large chart catalog | FusionCharts or Highcharts |

## What differs between libraries

- **Dataset types** are the library's own names: `line` and `bar` in Chart.js, `column` in Highcharts, `candlestick` in
  Lightweight Charts. Always use the names of the library's documentation.
- **Options** use the library's naming. The same PHP idea (`title()`) writes different options in each.
- **Helpers** with the same name can take different arguments. Every page lists its own, generated from the source.
- **Labels** become the X axis categories, the slice names or, for Lightweight Charts, the time axis.

Everything else, `labels()`, `dataset()`, `options()`, `load()`, rendering and live updates, is the same in all eight.

## Using 6.x?

6.x has fewer libraries (and C3, deprecated) and older majors: see the [6.x libraries](/v6/libraries/overview/).
