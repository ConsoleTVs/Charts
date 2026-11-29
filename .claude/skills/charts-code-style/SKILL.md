---
name: charts-code-style
description: Conventions actually used in consoletvs/charts (namespaces, docblocks, fluent setters, Collection handling, naming, Blade patterns) and the Pint config that enforces them. Use before writing or reviewing any PHP or Blade in src/ or tests/.
---

# charts-code-style

Rule one: match the surrounding code. The codebase is older than its tooling and is not perfectly consistent.

## PHP

- Namespaces mirror folders under `src/` (PSR-4 `ConsoleTVs\Charts\` => `src/`): `ConsoleTVs\Charts\Classes\Chartjs\Chart`,
  `ConsoleTVs\Charts\Features\Chartjs\Chart`. Library folder names are `Apexcharts`, `Billboard`, `Chartjs`, `Echarts`, `Frappe`,
  `Fusioncharts`, `Highcharts`, `Lightweightcharts` (note the casing; `make:chart` matches the argument case-insensitively against these folders).
- Every class, trait, method, property and constant has a substantial docblock, private and protected included. See
  "PHPDoc conventions" below; `tests/Arch/DocumentationTest.php` enforces the mechanical part.
- Every PHP file in `src/` starts with `declare(strict_types=1);`. Everything is natively typed: properties
  (`public array $labels = []`, `public int|string|null $height = 400`), parameters and return types. Where an input
  accepts several shapes use a union: `options(array|Collection $options, bool $overwrite = false): static`.
- Setters are fluent, declared `: static` and documented `@return static`. Exceptions: `dataset()` returns the new
  dataset; `container()`/`script()` return `\Illuminate\Contracts\View\View|static` (a view when called with no argument).
- Collection-or-array inputs are normalized at the top of the method (`BaseChart::labels()`):

  ```php
  if ($labels instanceof Collection) {
      $labels = $labels->toArray();
  }
  ```

- Constructors of `<Lib>\Chart`: call `parent::__construct()`, set `$this->container` and `$this->script` to
  `charts::<lib>.container|script`, then `$this->options([...defaults]);` (constructors never return a value; see `src/Classes/Chartjs/Chart.php`).
- Feature traits only call `$this->options([...])` (or `$this->displayLegend(...)` etc.) and return its result, typed `: static`.
- Formatting is pure: `format*()` methods compute on copies and never assign to the chart or dataset
  (see `BaseChart::resolveOptions()` and `formatDatasets()`).
- Short arrays `[]`, single quotes, `!$x` with no space after `!`, `=>` aligned in multi-line arrays
  (`'data'  => ...`, `'label' => ...`). Pint is configured not to touch these (below).
- JSON for scripts: encode with `ConsoleTVs\Charts\Support\Json::encode()`, never `json_encode()` directly (it would print
  `Raw` placeholders). Build callbacks with `rawObject()` / `Support\Raw`, never from untrusted input. Do not add new uses of
  `Balping\JsonRaw\*` classes (the aliases were removed in 8.0.0).
- Errors: plain `\Exception` (`BaseChart::script()`). No custom exception classes.

## PHPDoc conventions

Full rules: "Documentation rules" in `AGENTS.md`. The shape of a docblock, in this order:

1. Summary sentence, ending with a period. Then paragraphs: what it does, why it exists, behavior for empty/null input,
   side effects (mutation), pitfalls, security notes. Link symbols with `[name()]` or `{@see name()}`.
2. `Example:` (public methods and public properties, mandatory): the word on its own line, a blank ` *` line, then code
   indented by four spaces after the ` * `. Realistic code with the library's real option names; no real sleeps, no
   output that changes between runs.
3. Tags in this order, a blank ` *` line between groups: `@param`, `@return`, `@throws`, `@see`, `@deprecated`.
4. `@param type $name Meaning.` for every parameter, with the real name. The type may add detail the signature
   cannot (`array<string, mixed>`, `string|array|Collection`). Say what an accepted range or empty value means.
5. `@return static` for fluent methods (never `self`: libraries subclass), the concrete type otherwise. Constructors
   get no `@return` and never `return` a value.
6. `@throws` for exceptions the method itself throws, with the condition.
7. `@deprecated Deprecated since X.Y.Z, removed in N.0.0 (reason). Use Z.` Never mention a 7.0 release.
8. Properties: `@var` with a precise type (`class-string<DatasetClass>` for class names, never `object`) after the
   prose, plus an `Example:` when public. Constants: prose and `@var`.

Good (`BaseChart::apiWithLabels()`): says what, when to use it, how it relates to `api()`, has an example, exact types.

```php
/**
 * Returns the API payload that also carries the labels, as
 * `{"labels": [...], "datasets": ...}`.
 *
 * Return it from an endpoint used with [load()] when `<id>_refresh(url)`
 * must update the labels as well as the data. ... [api()] is unchanged.
 *
 * Example:
 *
 *     return response($chart->apiWithLabels(), 200, ['Content-Type' => 'application/json']);
 *
 * @return string The JSON text.
 */
```

Bad (what the codebase used to have, and what the test rejects): copy-pasted, wrong, no example.

```php
/**
 * Chartjs dataset class.       // in the Echarts chart: wrong library
 *
 * @var object                  // it holds a class-string
 */
public $dataset = Dataset::class;

/**
 * Set the chart options.
 *
 * @param array|Collection $options
 * @param bool             $overwrite   // method has `$plugins`, not `$options`
 *
 * @return self                          // a subclass returns itself: `static`
 */
```

Inline comments (`//`) explain a non obvious *why* (a workaround, a trade-off, a BC constraint), never what the next
line does. No commented-out code, no `dd()`/`dump()`/`var_dump()`/`ray()` (an arch test fails on them).

Blade: a `{{-- --}}` header comment documents the view's `$chart` variables and the JS globals it defines. A comment
followed by a newline compiles to nothing, so snapshots stay identical; check with `composer test`.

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

PHPStan: `phpstan.neon.dist`, level 9 via Larastan, no baseline file. New code must not add findings and must not add
a baseline. Array parameters and returns need value types in the docblock (`array<string, mixed>`, `Collection<int|string, mixed>`).
The only `ignoreErrors` entry is the `view-string` one for `View::make()` in `BaseChart`; do not add more.
