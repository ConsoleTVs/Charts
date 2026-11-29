---
name: charts-adding-library-or-feature
description: Step by step recipe for adding a new chart library (Classes, Features, Views, stub, tests) or a new fluent feature method to an existing library in consoletvs/charts. Use when asked to support a new JS charting library or to add a helper like title(), color() or displayLegend().
---

# charts-adding-library-or-feature

Read `charts-architecture` first. Additions must be backward compatible (see AGENTS.md).

## A. New fluent feature method on an existing library

1. Edit `src/Features/<Lib>/Chart.php` (chart-level) or `src/Features/<Lib>/Dataset.php` (dataset-level).
2. Add a docblock'd method that only delegates to `options()` and returns it:

   ```php
   public function displayLegend(bool $legend): static
   {
       return $this->options([
           'legend' => ['display' => $legend],
       ]);
   }
   ```

   Dataset features accept `Collection` where a list makes sense (see `src/Features/Chartjs/Dataset.php::color`):
   `if ($color instanceof Collection) { $color = $color->toArray(); }`.
3. Tests: add the method with representative args to the `$chartFeatures` or `$datasetFeatures` table in
   `tests/Unit/LibraryFeaturesTest.php` (use `'name#variant'` keys for extra argument sets), run
   `UPDATE_SNAPSHOTS=1 composer test`, and review `tests/__snapshots__/features/<lib>-chart.snap`.
4. If it changes rendering (e.g. a new view variable), also update the affected `tests/__snapshots__/render/*` and explain why.
5. Docs: the helper tables of `docs/src/content/docs/libraries/<lib>.md` are generated from the docblocks, so a good
   docblock (first sentence plus an `Example:` whose first line calls the method) IS the documentation. Run
   `npm run generate --prefix docs` and commit the changed page (CI runs `npm run generate:check`). Add a note to the
   page only for behavior the table cannot say.

## B. New chart library `Foo`

Folder and namespace segment is `Foo` (capitalized like the others); view folder and view names are lowercase `foo`.

1. `src/Features/Foo/Chart.php` and `src/Features/Foo/Dataset.php`: traits `ConsoleTVs\Charts\Features\Foo\{Chart,Dataset}`
   (an empty trait with a `//` body is fine).
2. `src/Classes/Foo/Dataset.php`: `extends DatasetClass`, `use DatasetFeatures`, constructor
   `(string $name, string $type, array $values)` calling `parent::__construct(...)`, and `format(...)` returning the array
   the JS library expects for ONE series. Take `array $labels = []` if the format needs them (Echarts, Fusioncharts, Highcharts).
3. `src/Classes/Foo/Chart.php`: `extends BaseChart`, `use ChartFeatures`, `public string $dataset = Dataset::class;`, a constructor
   that calls `parent::__construct()`, sets `$this->container = 'charts::foo.container'`, `$this->script = 'charts::foo.script'`,
   and then calls `$this->options([...defaults])` (no `return`). Override `formatDatasets()`, `formatLabels()` or `resolveOptions()` (computed options, on a copy) only if
   the library's data shape requires it.
4. `src/Views/foo/container.blade.php`: element with `id="{{ $chart->id }}"` and `{!! $chart->formatContainerOptions('css') !!}`
   (or `'html'`), then `@include('charts::loader')`.
5. `src/Views/foo/script.blade.php`: `<script {!! $chart->displayScriptAttributes() !!}>`, `function {{ $chart->id }}_create(data)`
   that sets `{{ $chart->id }}_rendered = true`, hides `<id>_loader`, and assigns `window.{{ $chart->id }} = ...`; an
   `function {{ $chart->id }}_update(payload) {...}` (always; `payload.labels` optional, `payload.datasets`; replaces the data, removes stale series; the `charts:update` listener in `init` calls it), an
   `@if ($chart->api_url)` block defining `var {{ $chart->id }}_refresh = function (url) {...}` that ends with `{{ $chart->id }}_update({{ $chart->id }}_unpack(data))`; finally `@include('charts::init')`.
   Copy `src/Views/highcharts/script.blade.php` as the closest template.
   Guards that bit the existing views: browsers expose every element id as `window.<id>`, so test for a method only the
   chart has before calling it on `window.<id>` (`removeSeries` rather than `remove` for Lightweight Charts, which would
   remove the container element). Libraries with a license or attribution condition (ApexCharts, Highcharts,
   FusionCharts, Lightweight Charts) document it in the class docblock, `UPGRADE.md` and `CHANGELOG.md`.
6. `make:chart`: no code change needed (`ChartsCommand` lists the folders of `src/Classes` as valid libraries, matches the argument
   case-insensitively and replaces `Library` in `src/Commands/stubs/chart.stub`). Add a command test case for `foo`.
7. Register the library in `chartLibraries()` in `tests/Support/helpers.php`, and add it to the tables in
   `tests/Unit/LibraryFeaturesTest.php` and `tests/Unit/LibraryFormatTest.php`, to the needle table in
   `tests/Feature/LoadingTest.php`, and add the real library to `tests/js/package.json` (pinned major), `libraries` and
   `scenarios` in `tests/js/real.js` and the scenarios in `tests/Feature/RealLibraryTest.php` (assert the library's own
   resolved options, and that `<id>_refresh()` replaces data and labels). Also add it to the end-to-end suite: `Demo` in `workbench/app/Support/Demo.php`, `LIBRARIES` and the label reader in `tests/js/e2e/fixtures.js`. `RealLibraryTest` also dispatches a `charts:update` event per library (add the library to `$classes`); add its CDN URL to `BaseChart::LIBRARY_CDN` and, if its labels are not a plain list, override `exportLabels()`.
8. `UPDATE_SNAPSHOTS=1 composer test`; review every new snapshot under `tests/__snapshots__/render/foo-*` and `features/foo-*`
   (container, script inline, script API, script API without datasets, custom container).
9. Docs (required, `docs/README.md` explains the site): copy `docs/src/content/docs/libraries/chartjs.md` to
   `libraries/foo.md` (title, `sidebar.order`, the facts table with the `make:chart` key, class and supported major, the
   CDN tag, an example, dataset types, license or attribution notes, and the two `<!-- generated:helpers -->` markers),
   add the library to the tables of `libraries/overview.md`, `getting-started/configuration.md` (accepted
   `default_library` values), `getting-started/introduction.md`, `guides/creating-charts.md` (the `Library` argument),
   `integrations/inertia.md` (the `library` row) and the home page cards (`index.mdx`), and to `src/pages/llms.txt.ts`
   if it names the libraries. Run `npm run generate --prefix docs`, then `npm run build --prefix docs` (strict link
   validation). The 6.x docs are frozen: never add a library there.
10. `composer test && composer analyse && composer lint`. Mention the library in `README.md` only if the maintainer asks.

## Checklist

- Public names (`<id>_create`, `window.<id>`, `<id>_refresh`, `<id>_loader`) follow the contract.
- No new required `composer.json` dependency without discussion.
- A new library has a docs page and a changed helper has its docblock regenerated into the docs (see steps 5 and 9).
- New public properties are snake_case or camelCase to match their neighbours, documented with `@var`.
