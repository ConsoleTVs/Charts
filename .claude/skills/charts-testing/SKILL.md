---
name: charts-testing
description: How the consoletvs/charts test suite is organized (Pest + Orchestra Testbench), how to write and update snapshot tests with deterministic chart ids, and how to run one CI matrix combination locally. Use when adding or changing tests, when a snapshot test fails, or when CI fails on a specific PHP/Laravel combo.
---

# charts-testing

## Layout

```
phpunit.xml.dist            testsuite "Charts", directory tests/, suffix Test.php
tests/Pest.php              uses(TestCase::class)->in('Unit','Feature'); requires the helper files below
tests/TestCase.php          Orchestra Testbench TestCase registering ChartsServiceProvider
tests/Support/snapshot.php  assertMatchesSnapshot($actual, 'dir/name')
tests/Support/helpers.php   TEST_CHART_ID, chartLibraries(), makeChart($class), pretty(), featureOptions()
tests/Unit/                 BaseChartTest, DatasetClassTest, LibraryFormatTest, LibraryFeaturesTest
tests/Feature/              RenderTest (HTML snapshots), ChartsCommandTest, ServiceProviderTest
tests/Arch/                 DocumentationTest: reflects over src/ and fails on missing/short docblocks, missing Example:, wrong @param; plus the no dd()/dump() arch rule. Its failure message lists every offender.
tests/Feature/JavaScriptSyntaxTest.php  runs every rendered script twice with Node (tests/Support/run-script.js); skipped without node, CI has it
tests/Feature/RealLibraryTest.php       runs rendered scripts in jsdom against the REAL Chart.js 4, ECharts 6, Frappe 2, FusionCharts 4, Highcharts 13, Billboard.js 4, ApexCharts 8, Lightweight Charts 5 (tests/js: package.json, lockfile, real.js with the assertions); `npm ci --prefix tests/js` first; skips locally without node_modules, CI sets CHARTS_REQUIRE_JS=1 to fail instead
tests/Feature/ComponentTest.php, LivewireTest.php   <x-charts::chart> output and a real Livewire render (Livewire is require-dev; TestCase registers its provider and an app key)
tests/Feature/InertiaPayloadTest.php    PHP json_encode($chart) -> tests/js/render-chart.js draws it with real Chart.js/ECharts via docs-snippets/render-chart.mjs
tests/Unit/ToArrayTest.php              id(), updatePayload(), toArray(), Raw refusal
tests/js/env.js                         jsdom helpers shared by real.js and render-chart.js
tests/js/e2e/*.spec.js                  Playwright in REAL Chromium, Firefox and WebKit (plain.spec.js: render, API + refresh, charts:update, script twice, view transitions; livewire.spec.js: Livewire 4 action, morph, wire:navigate, late chart), all 8 libraries; fixtures.js fails any test on a console error
tests/js/playwright.config.js           starts `vendor/bin/testbench serve` (port 8765) itself; report in tests/js/e2e-report, traces in tests/js/e2e-results (git ignored)
testbench.yaml, workbench/              the demo Laravel app of the e2e tests: routes (workbench/routes/web.php), Livewire pages (Dashboard, Other, Late), Demo::chart() (workbench/app/Support/Demo.php), library files served from tests/js/node_modules
tests/__snapshots__/        <area>/<name>.snap  (render/, features/, format/, command/)
```

Tests are written in Pest style (`it()`, `describe()`, `expect()`). Autoload-dev namespace is `ConsoleTVs\Charts\Tests\`.

## Deterministic ids

`BaseChart::__construct()` makes a random id, which would break snapshots. `makeChart(Class)` sets
`$chart->id = TEST_CHART_ID` (`testchartidabcdefghijklm`) after construction. It also adds labels `Jan, Feb, Mar` and datasets
`Users` (line `[1,2,3]`) and `Orders` (bar `[3,2]`, padded to `[3,2,0]`). For charts built by hand, set `$chart->id = TEST_CHART_ID`.

## Writing a snapshot test

```php
it('renders the Foo script in API mode', function () {
    $chart = makeChart(Foo\Chart::class)->load('/api/chart-data');

    assertMatchesSnapshot($chart->script()->render(), 'render/foo-script-api');
});
```

Use `->render()` on the `View` returned by `container()`/`script()` to get the string. For arrays use
`assertMatchesSnapshot(pretty($array), 'features/foo-chart')`. Snapshots are compared byte for byte; a missing file fails with a
hint instead of being created silently.

## Updating snapshots

```bash
UPDATE_SNAPSHOTS=1 composer test
git diff tests/__snapshots__     # review every hunk; unexpected diffs mean a behavior change
```

Only update when the behavior change is intended and mentioned in the PR. Never update just to turn CI green.

## Pinning known bugs

A bug that is known but not fixed yet is asserted as current behavior and named accordingly (`(existing bug)` in the test
name). If you fix one, change that test and say so in the PR. Fixed bugs get a regression test; the 8.0.0 ones live in
`tests/Unit/FixesTest.php`.

## make:chart tests

`tests/Feature/ChartsCommandTest.php` writes to `app/Charts` inside the Testbench skeleton (under `vendor/`) and deletes it in
`beforeEach`/`afterEach`. Use `$this->artisan('make:chart', [...])` or `Artisan::call`.

## Running one CI combination locally

Use a throwaway copy so `composer.json` is not modified in your working tree:

```bash
# PHP 8.3 + Laravel 12 (Testbench 10)
php -v
composer require --dev --no-update "laravel/framework:12.*" "orchestra/testbench:10.*"
composer update --prefer-stable
composer test
git checkout composer.json && composer update   # restore
```

Mapping: Laravel 12 => Testbench 10, 13 => Testbench 11. The package needs PHP >= 8.3 (Laravel 13 too). CI matrix: PHP 8.3, 8.4, 8.5 x Laravel 12, 13, plus one `--prefer-lowest` run (PHP 8.3 + Laravel 12). Lowest deps: `composer update --prefer-lowest`.
## End-to-end tests (real Chromium, Firefox, WebKit)

```bash
composer install && npm ci --prefix tests/js
npx --prefix tests/js playwright install chromium firefox webkit   # once; --with-deps on a fresh Linux box
npm run e2e --prefix tests/js                          # all libraries and browsers, ~45 s
npm run e2e --prefix tests/js -- --project=webkit      # one browser
npx playwright test e2e/livewire.spec.js -g chartjs    # from tests/js: one file or title
npx playwright show-report e2e-report                  # from tests/js, after a failure; traces: show-trace
```

Playwright starts the Testbench workbench itself (reusing a server already on port 8765 when not in CI). A new library
needs an entry in `Demo::CLASSES`/`Demo::ASSETS` (`workbench/app/Support/Demo.php`), `LIBRARIES` and a label reader in
`tests/js/e2e/fixtures.js`. Every test fails on a browser console error. Firefox skips the cross-document view transition scenario (unsupported; the reason is in the test); skip other browser gaps the same way, per scenario, with a reason. Livewire pages are real: if a script breaks
only there, check the compiled HTML for `<!--[if BLOCK]>` markers inside the JavaScript.

CI also runs `composer analyse` (PHPStan, PHP 8.3) and `composer lint` (Pint); run them before pushing. The `e2e` job (a matrix over Chromium, Firefox and WebKit: PHP 8.4, latest Laravel, Node LTS; uploads the report on failure) is part of the aggregate check `ci-passed`.

## Documentation site checks

`docs/` has its own checks (CI job `docs-build`, part of `ci-passed`); they are not part of `composer test`:
`npm run generate:check` (generated pages up to date), `npm run check` (astro check), `npm run build` (strict internal
links) and `npm run a11y` (axe over every built page). Run them from `docs/` after `npm ci`.
