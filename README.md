# Charts 6.x (maintenance)

[![Latest version on Packagist](https://img.shields.io/packagist/v/consoletvs/charts)](https://packagist.org/packages/consoletvs/charts)

> **This is the `6.x` maintenance branch.** The current major is **8.x** (PHP 8.3+, Laravel 12 and 13), developed on
> [`main`](https://github.com/ConsoleTVs/Charts). `6.x` only receives security and bug fixes, for applications that
> still run PHP 8.2 or Laravel 11. New projects should use 8.x. There is no version 7: an old, pulled release used the
> number (see [Versions and support](https://charts.erik.cat/project/versions/)).

Charts is a Laravel package that renders charts from PHP. You describe a chart (labels, datasets, options) in a PHP
class and print it in Blade; the package writes the HTML and JavaScript for the charting library you picked and can load
the data over AJAX with a loading animation. 6.x supports Chart.js (v2 option layout), ECharts, Frappe Charts,
FusionCharts, Highcharts and C3 (deprecated).

## Requirements

- PHP 8.2 or newer
- Laravel 11, 12 or 13

## Installation

```bash
composer require consoletvs/charts:^6.0
```

## Documentation

- 6.x documentation: [charts.erik.cat/v6/](https://charts.erik.cat/v6/)
- Current (8.x) documentation: [charts.erik.cat](https://charts.erik.cat)
- Moving to 8.x: [upgrade guide](https://charts.erik.cat/upgrading/6x-to-8/) (the same text is in `UPGRADE.md` on
  [`main`](https://github.com/ConsoleTVs/Charts/blob/main/UPGRADE.md))

## Contributing and security

Fixes for 6.x are pull requests against the `6.x` branch; features go to `main`. See
[CONTRIBUTING.md](https://github.com/ConsoleTVs/Charts/blob/main/CONTRIBUTING.md). Report vulnerabilities privately as
described in [SECURITY.md](SECURITY.md).

## License

MIT. See [LICENSE](LICENSE).
