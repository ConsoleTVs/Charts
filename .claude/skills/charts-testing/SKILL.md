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
# PHP 8.2 + Laravel 11 (Testbench 9)
php -v
composer require --dev --no-update "laravel/framework:11.*" "orchestra/testbench:9.*"
composer update --prefer-stable
composer test
git checkout composer.json && composer update   # restore
```

Mapping: Laravel 11 => Testbench 9, 12 => Testbench 10, 13 => Testbench 11. Laravel 11/12 need PHP >= 8.2, Laravel 13 needs PHP >= 8.3. Lowest deps: `composer update --prefer-lowest`.
CI also runs `composer analyse` (PHPStan, PHP 8.3) and `composer lint` (Pint); run them before pushing. Aggregate check: `ci-passed`.
