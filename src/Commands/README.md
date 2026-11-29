# Charts Commands

The Artisan commands of the package. There is one: `make:chart`.

## Layout

| File | Role |
| --- | --- |
| `ChartsCommand.php` | The `make:chart` generator, built on Laravel's `GeneratorCommand`. |
| `stubs/chart.stub` | Template of the generated class. `DummyNamespace` and `DummyClass` are filled by Laravel, `Library` by the command. |

The service provider registers the command, only when running in the console.

## Core concepts

- The class is written to `app/Charts` (namespace `App\Charts`) and extends `ConsoleTVs\Charts\Classes\<Library>\Chart`.
- The library is the optional second argument, or `config('charts.default_library')` (`Chartjs` unless changed).
- Libraries are discovered from the folders of `src/Classes`, and matched case insensitively, so `chartjs`, `ChartJS`
  and `Chartjs` are equal.
- An unknown library fails before anything is written, and so does a chart that already exists. Both exit with code 1.

## Typical usage

```bash
php artisan make:chart SalesChart             # default library
php artisan make:chart Reports/SalesChart highcharts
```

Generated `app/Charts/SalesChart.php`:

```php
namespace App\Charts;

use ConsoleTVs\Charts\Classes\Chartjs\Chart;

class SalesChart extends Chart
{
    public function __construct()
    {
        parent::__construct();
    }
}
```

Set labels, datasets and options inside the constructor, then build the chart in a controller with `new SalesChart`.

## Caveats

- The `Library` placeholder is replaced everywhere in the stub output, so avoid class names containing that word.
- The stub is part of the contract tested in `tests/Feature/ChartsCommandTest.php`; changing it changes what users
  generate.

## Related

`src/ChartsServiceProvider.php`, `src/Config/charts.php`, `src/Classes`.
