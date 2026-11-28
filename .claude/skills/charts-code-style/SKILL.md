---
name: charts-code-style
description: Conventions actually used in consoletvs/charts (namespaces, docblocks, fluent setters, Collection handling, naming, Blade patterns) and the Pint config that enforces them. Use before writing or reviewing any PHP or Blade in src/ or tests/.
---

# charts-code-style

Rule one: match the surrounding code. The codebase is older than its tooling and is not perfectly consistent.

## PHP

- Namespaces mirror folders under `src/` (PSR-4 `ConsoleTVs\Charts\` => `src/`): `ConsoleTVs\Charts\Classes\Chartjs\Chart`,
  `ConsoleTVs\Charts\Features\Chartjs\Chart`. Library folder names are `C3`, `Chartjs`, `Echarts`, `Frappe`,
  `Fusioncharts`, `Highcharts` (note the casing; `make:chart` matches the argument case-insensitively against these folders).
- Every property and method has a docblock: description, `@param type $name`, blank line, `@return self` (see
  `src/Classes/BaseChart.php`). Short `@var` docblocks on properties. Keep them.
- Public API is untyped where it accepts several shapes; scalar type hints are used where it does not:
  `public function height(int $height)`, `public function loader(bool $loader)`, `options($options, bool $overwrite = false)`.
- Setters are fluent and return `$this`, documented `@return self`. Exceptions: `dataset()` returns the new dataset;
  `container()`/`script()` return a `View` when called with no argument.
- Collection-or-array inputs are normalized at the top of the method (`BaseChart.php:147-169`):

  ```php
  if ($labels instanceof Collection) {
      $labels = $labels->toArray();
  }
  ```

- Constructors of `<Lib>\Chart`: call `parent::__construct()`, set `$this->container` and `$this->script` to
  `charts::<lib>.container|script`, then `return $this->options([...defaults])` (see `src/Classes/Chartjs/Chart.php`).
- Feature traits only call `$this->options([...])` (or `$this->displayLegend(...)` etc.) and return its result.
- Short arrays `[]`, single quotes, `!$x` with no space after `!`, `=>` aligned in multi-line arrays
  (`'data'  => ...`, `'label' => ...`). Pint is configured not to touch these (below).
- JSON for scripts: encode with `ConsoleTVs\Charts\Support\Json::encode()`, never `json_encode()` directly (it would print
  `Raw` placeholders). Build callbacks with `rawObject()` / `Support\Raw`, never from untrusted input. Do not add new uses of
  the deprecated `Balping\JsonRaw\*` aliases.
- Errors: plain `\Exception` (`BaseChart::script()`). No custom exception classes.

## Naming inconsistency (do not "fix")

Public properties mix snake_case (`api_url`, `special_datasets`, `default_colors`) and camelCase (`loaderColor`,
`pluginsViews`, `scriptAttributes`, `specialDatasets` on datasets). Public properties are API. Match the neighbours when
adding one, never rename an existing one.

## Blade

- Escaped output `{{ $chart->id }}` for ids and scalar values; raw `{!! ... !!}` for pre-formatted JS/JSON/HTML
  (`{!! $chart->formatOptions(false, true) !!}`, `{!! $chart->formatContainerOptions('css') !!}`).
- Every script view ends with `@include('charts::init')`; every container view ends with `@include('charts::loader')`.
- Every JS identifier is prefixed with the chart id: `{{ $chart->id }}_create`, `window.{{ $chart->id }}`.
- API-only code is wrapped in `@if ($chart->api_url) ... @endif` (the `_refresh` function).
- The loader is toggled via `style.display` in `_create` and `_refresh`; `$chart->loader` only sets its initial
  `opacity` (`src/Views/loader.blade.php`).
- Script tag attributes come from `{!! $chart->displayScriptAttributes() !!}`.
- Any PHP value inside JS goes through `{!! $chart->jsonEncodeForScript($value) !!}`.

## Static analysis and formatting

`pint.json` uses the `laravel` preset with these rules turned OFF so `src/` stays untouched:
`binary_operator_spaces` (aligned `=>`), `fully_qualified_strict_types`, `no_superfluous_phpdoc_tags`,
`not_operator_with_successor_space`, `phpdoc_align`, `phpdoc_indent`, `phpdoc_separation`, `phpdoc_trim`.
`tests/__snapshots__` is excluded. Commands: `composer lint` (check), `composer lint:fix` (write).

PHPStan: `phpstan.neon.dist`, level 5 via Larastan, existing findings in `phpstan-baseline.neon`. New code must not add
findings; remove baseline entries when you fix what they describe.
