---
title: Installation
description: Install the Charts package with Composer on PHP 8.3+ and Laravel 12 or 13, and publish the config and views if you need them.
sidebar:
  order: 2
---

Charts requires PHP 8.3 or newer and Laravel 12 or 13 (`illuminate/support` and `illuminate/console`). It has no other
dependency.

## Composer

```bash
composer require consoletvs/charts:^8.0
```

Laravel discovers the service provider (`ConsoleTVs\Charts\ChartsServiceProvider`) automatically; there is nothing to
register.

:::note
Still on PHP 8.2 or Laravel 11? Stay on `^6.0`, which keeps working there. See [Versions and support](/project/versions/).
:::

## Publish the configuration (optional)

```bash
php artisan vendor:publish --tag=charts_config
```

This copies `config/charts.php`. See [Configuration](/getting-started/configuration/) for the two settings.

## Publish the views (optional)

```bash
php artisan vendor:publish --tag=charts_views
```

The views land in `resources/views/vendor/charts` and win over the package views. Publish them only to change the
generated HTML or JavaScript. A published copy does not receive later package changes by itself: re-publish with
`--force` after an upgrade and re-apply your edits.

## Load the JavaScript library

The package never bundles a charting library. The page that shows a chart must load the library before the chart
script runs, with a CDN tag or through your bundler. Each [library page](/libraries/overview/) lists the tag; for
example Chart.js:

```html
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
```

## Check it works

```bash
php artisan make:chart SalesChart chartjs
```

You should see `[Charts] Chart created!` and a new file in `app/Charts`. Continue with the [quick start](/getting-started/quick-start/).
