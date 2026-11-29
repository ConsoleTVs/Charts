---
title: Installation
description: Install Charts 6.x with Composer on PHP 8.2+ and Laravel 11, 12 or 13, and publish its config and views.
sidebar:
  order: 2
---

Charts 6.x requires PHP 8.2 or newer and Laravel 11, 12 or 13 (`illuminate/support` and `illuminate/console`). It has no
other dependency.

## Composer

```bash
composer require consoletvs/charts:^6.0
```

Laravel discovers the service provider (`ConsoleTVs\Charts\ChartsServiceProvider`) automatically.

## Publish the configuration (optional)

```bash
php artisan vendor:publish --tag=charts_config
```

## Publish the views (optional)

```bash
php artisan vendor:publish --tag=charts_views
```

The views land in `resources/views/vendor/charts` and win over the package views. Publish them only to change the
generated HTML or JavaScript.

## Load the JavaScript library

The package does not bundle a charting library. Load it on the page before the chart script, with a CDN tag or your
bundler; [each library page](/v6/libraries/overview/) lists the tag. For Chart.js:

```html
<script src="https://cdn.jsdelivr.net/npm/chart.js@2.9.4/dist/Chart.min.js"></script>
```

## Requirements changed in 8.x

8.x needs PHP 8.3+ and Laravel 12 or 13. If you are on PHP 8.2 or Laravel 11, stay on `^6.0`.
