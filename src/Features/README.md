# Charts Features

Traits with the fluent, library specific helper methods (`title()`, `color()`, `displayLegend()`, ...).

## Layout

`src/Features/<Lib>/Chart.php` is used by `Classes\<Lib>\Chart`, and `src/Features/<Lib>/Dataset.php` by
`Classes\<Lib>\Dataset`. The library folders are `C3` (deprecated), `Chartjs`, `Echarts`, `Frappe`, `Fusioncharts`
and `Highcharts`.

## Core concepts

- A helper only translates a PHP call into the library's option names and calls `$this->options([...])`. It returns
  that result, which is the chart (or dataset), so calls chain.
- The traits do not declare `options()`; they rely on the host class (`BaseChart` or `DatasetClass`). That is why
  they are traits and not standalone classes.
- Helpers are plain conveniences. Anything they do can be done with `options()` directly, which is also the escape
  hatch for options that have no helper.
- Helper names repeat across libraries (`title()`, `label()`, `displayLegend()`, `minimalist()`) but the arguments
  and the options they write differ, because each follows its JavaScript library.

## Typical usage

```php
$chart = new \ConsoleTVs\Charts\Classes\Highcharts\Chart;
$chart->title('Sales')->label('Revenue')->labelsRotation(-45);   // Features\Highcharts\Chart
$chart->dataset('Users', 'column', [1, 2, 3])->color('#3490DC'); // Features\Highcharts\Dataset

// Same effect as title('Sales') without the helper:
$chart->options(['title' => ['text' => 'Sales']]);
```

## Adding a helper

Add a method to the library's trait that calls `$this->options([...])`, document it (what option it writes, the
accepted values, an `Example:`), and cover it in `tests/Unit/LibraryFeaturesTest.php`. See
`.claude/skills/charts-adding-library-or-feature/SKILL.md`.

## Caveats

- Some helpers have non obvious behavior, which their docblocks state: `minimalist()` has an inverted argument,
  `Frappe\Chart::hideLine()` writes `hideDots`, `Echarts\Chart::export()` ignores its first argument, and
  `Chartjs\Dataset::label()` is overridden by the dataset name.
- `Echarts\Chart::theme()` is the one helper that does not touch `options()`; it sets the `$theme` property.
- The C3 traits are deprecated together with the library.

## Related

`src/Classes` (the classes that use these traits).
