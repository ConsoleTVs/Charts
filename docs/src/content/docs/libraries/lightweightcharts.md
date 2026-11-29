---
title: Lightweight Charts
description: Use TradingView Lightweight Charts 5 with Charts for Laravel - time series and candlesticks, the CDN tag, the mandatory TradingView attribution and helpers.
sidebar:
  order: 9
---

[TradingView Lightweight Charts](https://www.tradingview.com/lightweight-charts/) draws fast time series and financial
charts on a canvas.

| | |
| --- | --- |
| `make:chart` key | `lightweightcharts` |
| Chart class | `ConsoleTVs\Charts\Classes\Lightweightcharts\Chart` |
| Supported major | Lightweight Charts 5 |
| License | Apache-2.0, **with a mandatory attribution to TradingView** |

:::danger[Attribution is mandatory]
The license requires you to credit TradingView and link to <https://www.tradingview.com> on the page that shows the
chart. The TradingView logo in the corner of the chart (`layout.attributionLogo`) does this, so the package keeps it
**on by default** and offers no helper to turn it off. Only set
`options(['layout' => ['attributionLogo' => false]])` when the page already carries the notice and the link the license
requires.
:::

## Load the library

```html
<script src="https://cdn.jsdelivr.net/npm/lightweight-charts@5/dist/lightweight-charts.standalone.production.js"></script>
```

## Example

```php
$chart = new \ConsoleTVs\Charts\Classes\Lightweightcharts\Chart;
$chart->displayGrid(false);
$chart->labels(['2025-01-02', '2025-01-03', '2025-01-06']);
$chart->dataset('Close', 'line', [101.5, 103.2, 102.8])->color('#3490DC');
$chart->dataset('Price', 'candlestick', [[100, 104, 99, 101.5], [101.5, 105, 101, 103.2], [103.2, 104, 102, 102.8]]);
```

## Labels and dataset types

- The **labels are the time axis**: each label becomes the `time` of the point at the same position. Use `YYYY-MM-DD`
  strings or UTC timestamps in seconds, in strictly ascending order.
- A dataset type is a series type: `line`, `area`, `bar`, `candlestick`, `histogram` or `baseline`.
- A `candlestick` or `bar` value is `[open, high, low, close]`.
- Datasets are not stored in the options: the script adds one series per dataset and fills it with `setData()`.
- `autoSize` is on, so the chart fills its container; give the container a [height](/guides/creating-charts/#size-and-loader).

## Helpers

These tables are generated from `src/Features/Lightweightcharts` when the docs are built.

<!-- generated:helpers -->

### Chart helpers

| Method | What it does | Example |
| --- | --- | --- |
| `displayAxes(bool $axes)` | Shows or hides both axes (Lightweight Charts `rightPriceScale.visible` and `timeScale.visible`). | `$chart->displayAxes(false);` |
| `displayGrid(bool $grid)` | Shows or hides the vertical and horizontal grid lines (Lightweight Charts `grid.vertLines.visible` and `grid.horzLines.visible`). | `$chart->displayGrid(false);` |
| `timeVisible(bool $visible)` | Shows the time of day on the time axis and the crosshair (Lightweight Charts `timeScale.timeVisible`). | `$chart->timeVisible(true);` |
| `layoutColors(string $background, string $text)` | Sets the chart background and the color of the axis texts (Lightweight Charts `layout.background` as a solid color, and `layout.textColor`), which is how a dark theme is made. | `$chart->layoutColors('#131722', '#d1d4dc');` |

### Dataset helpers

| Method | What it does | Example |
| --- | --- | --- |
| `color(string $color)` | Sets the main color of the series. | `$dataset->color('#3490DC');` |
| `candleColors(string $up, string $down)` | Sets the colors of rising and falling `bar` and `candlestick` points (Lightweight Charts `upColor`, `downColor` and, for candles, the wick and border colors, which follow them). | `$dataset->candleColors('#26a69a', '#ef5350');` |
| `pane(int $pane)` | Draws the series in another pane of the chart (the paneIndex argument of `chart.addSeries()`), for example a volume histogram under the price. | `$chart->dataset('Volume', 'histogram', $volumes)->pane(1);` |

The script URL that `toArray()['cdn']` reports for this library: `https://cdn.jsdelivr.net/npm/lightweight-charts@5/dist/lightweight-charts.standalone.production.js`.

<!-- /generated:helpers -->
