# Charts

Charts is a Laravel package that renders charts from PHP. You describe a chart (labels, datasets, options) in a PHP
class and print it in Blade; the package writes the HTML and JavaScript for one of eight charting libraries, can load
the data over AJAX with a loading animation, updates charts live from Livewire and passes them as props to Inertia.

Requires PHP 8.3+ and Laravel 12 or 13. The JavaScript libraries are not bundled: your page loads the one you use.

## Supported libraries

| Library | `make:chart` key | Version | License |
| --- | --- | --- | --- |
| [Chart.js](https://www.chartjs.org) | `chartjs` | 4 | MIT |
| [ECharts](https://echarts.apache.org) | `echarts` | 6 | Apache-2.0 |
| [Highcharts](https://www.highcharts.com) | `highcharts` | 13 | Commercial (free for non-commercial use) |
| [Frappe Charts](https://frappe.io/charts) | `frappe` | 2 | MIT |
| [FusionCharts](https://www.fusioncharts.com) | `fusioncharts` | 4 | Commercial |
| [Billboard.js](https://naver.github.io/billboard.js) | `billboard` | 4 | MIT |
| [ApexCharts](https://apexcharts.com) | `apexcharts` | 8 | Dual: free under USD 2M annual revenue, otherwise commercial |
| [TradingView Lightweight Charts](https://www.tradingview.com/lightweight-charts/) | `lightweightcharts` | 5 | Apache-2.0, attribution to TradingView required |

The package itself is MIT. The licenses above are the libraries' own: check that yours covers your use.

## Install

```bash
composer require consoletvs/charts:^8.0
```

Upgrading from 6.x? Read [UPGRADE.md](UPGRADE.md). (Version 7 does not exist: an old, pulled release used the number,
so it was skipped.)

## Quick start

```bash
php artisan make:chart SalesChart chartjs   # creates app/Charts/SalesChart.php
```

```php
$chart = new \App\Charts\SalesChart;
$chart->labels(['Jan', 'Feb', 'Mar'])->dataset('Users', 'line', [10, 20, 15]);

return view('dashboard', ['chart' => $chart]);
```

```blade
<script src="https://cdn.jsdelivr.net/npm/chart.js@4"></script>
<x-charts::chart :chart="$chart" />
```

Livewire live updates (`$this->dispatch('charts:update', ...$chart->updatePayload())`) and Inertia props are covered in
the [Livewire](https://charts.erik.cat/integrations/livewire/) and [Inertia](https://charts.erik.cat/integrations/inertia/)
guides.

## Documentation

The documentation for 8.x and 6.x is at [charts.erik.cat](https://charts.erik.cat) (a version selector is in the header).
Its source is the [`docs/`](docs/) folder (Astro Starlight; see [`docs/README.md`](docs/README.md) to run it). Every
public method in `src/` also has a docblock with an example, and each folder under `src/` has a `README.md`.

- [Getting started](https://charts.erik.cat/getting-started/introduction/) and the [libraries](https://charts.erik.cat/libraries/overview/)
- [Upgrading from 6.x](https://charts.erik.cat/upgrading/6x-to-8/) ([UPGRADE.md](UPGRADE.md))
- For AI agents: [`/llms.txt`](https://charts.erik.cat/llms.txt) and [`/llms-full.txt`](https://charts.erik.cat/llms-full.txt)

## License

MIT. See [LICENSE](LICENSE).
