# AGENTS.md

`consoletvs/charts` is a Laravel package (~4.4M installs) that renders charts from PHP. You build a chart object
(`labels()`, `dataset()`, `options()`, ...) and echo `$chart->container()` and `$chart->script()` in Blade (or use `<x-charts::chart :chart="$chart" />`). It also works with Livewire (live updates) and Inertia (`toArray()` props). It supports
eight JS libraries, each at its latest major: Apexcharts (ApexCharts 8), Billboard (Billboard.js 4, the C3 replacement), Chartjs (Chart.js 4), Echarts (6), Frappe (2), Fusioncharts (4), Highcharts (13), Lightweightcharts (TradingView Lightweight Charts 5) (C3 was removed in 8.0.0). Licenses to respect: ApexCharts is dual licensed (free under USD 2M revenue, else commercial), Highcharts and FusionCharts are commercial, and Lightweight Charts requires TradingView attribution, so `layout.attributionLogo` stays ON by default and never gets a helper that turns it off. Upgrading a library means updating `tests/js/package.json` and the assertions in `tests/js/real.js` too. Requires PHP ^8.3 and Laravel 12-13. The JS libraries themselves are NOT bundled;
the host app loads them.

## Directory map

| Path | Role |
| --- | --- |
| `src/Classes/BaseChart.php`, `src/Classes/DatasetClass.php` | Core chart and dataset. All state and fluent setters live here. |
| `src/Classes/<Lib>/{Chart,Dataset}.php` | Per-library subclasses: default options, view names, `format*()` output. `<Lib>` is `Apexcharts`, `Billboard`, `Chartjs`, `Echarts`, `Frappe`, `Fusioncharts`, `Highcharts` or `Lightweightcharts`. |
| `src/Features/<Lib>/{Chart,Dataset}.php` | Traits with library-specific fluent helpers (`title()`, `color()`, ...). Each only calls `$this->options([...])`. |
| `src/Views/<lib>/{container,script}.blade.php` | Per-library HTML container and JS. Namespace `charts::<lib>.container` / `.script`. |
| `src/Views/init.blade.php`, `src/Views/loader.blade.php`, `src/Views/livewire.blade.php` | Shared partials: data loading/fetch bootstrap, spinner, and the Livewire `morph.added` hook that runs scripts of charts inserted by a later response. |
| `workbench/`, `testbench.yaml` | The demo Laravel app (Testbench workbench) the Playwright e2e tests run against. Dev only, export-ignored. |
| `src/Commands/ChartsCommand.php`, `src/Commands/stubs/chart.stub` | `php artisan make:chart Name [library]` generator (writes to `App\Charts`). |
| `src/Components/Chart.php`, `src/Views/components/chart.blade.php` | The `<x-charts::chart>` Blade component: `<div wire:ignore>` around `container()` and `script()`. Registered by `Blade::componentNamespace()` in the provider. |
| `docs-snippets/` | `render-chart.mjs` (`renderChart()` for Inertia props, tested in `tests/js/render-chart.js`); its README points to the Inertia page of the docs site, which inlines this file. Never published as a package, export-ignored. |
| `docs/` | The documentation website (Astro Starlight, its own `package.json`, Node pinned in `docs/.nvmrc`): 8.x at the root, 6.x under `docs/src/content/docs/v6`, version selector via `starlight-versions`. Export-ignored; not scanned by PHPUnit, PHPStan or Pint. See `docs/README.md` and "Documentation website" below. |
| `src/Support/{Raw,Json}.php` | `Raw` marks verbatim JS (callbacks); `Json::encode()` is the only JSON encoder to use. |
| `src/Config/charts.php` | `default_library` (used by `make:chart`). |
| `src/ChartsServiceProvider.php` | Merges config, registers the `charts` view namespace, registers the command, publishes config and views. |
| `tests/` | Pest + Orchestra Testbench. Snapshots in `tests/__snapshots__/`. `tests/Arch/DocumentationTest.php` enforces the documentation rules. |
| `.claude/skills/` | Task-specific guides for agents (see bottom). |

## How a chart renders, end to end

1. Host code does `new App\Charts\Foo` (extends `ConsoleTVs\Charts\Classes\<Lib>\Chart`). The constructor generates a
   random 25-letter `$id`, sets `$container`/`$script` to `charts::<lib>.container|script`, then applies default options.
2. `labels()`, `dataset($name, $type, $values)`, `options()`, `load($url)` etc. mutate public properties. `dataset()`
   instantiates the class named by `$dataset` (the library's `Dataset`) and returns it for chaining (`->color()`).
3. `{!! $chart->container() !!}` renders `charts::<lib>.container` (a `<div>`/`<canvas id="{{ $id }}">`) plus
   `charts::loader` (a spinner with id `<id>_loader`).
4. `{!! $chart->script() !!}` throws if there are no datasets and no `api_url`. Otherwise it renders
   `charts::<lib>.script`, which defines `function <id>_create(data)` (builds the JS chart, assigns `window.<id>`,
   sets `<id>_rendered = true`, hides the loader) and, in API mode, `var <id>_refresh = function (url)`. Top-level declarations use `var` (never `let`) so the script can be
   executed twice (Turbo, Livewire) without a redeclaration `SyntaxError`.
5. The script view ends with `@include('charts::init')`: declares `<id>_rendered`, `<id>_api_url`, `<id>_unpack` and `<id>_load`. `<id>_load` runs
   immediately when `document.readyState === 'complete'` (scripts injected after `load`), else on `window` `load`; it also
   runs on `turbolinks:load`, `turbo:load` and `livewire:navigated` (idempotent via `<id>_rendered` and an element check). Inline mode calls `<id>_create(<formatDatasets() JSON>)`; API mode does
   `fetch(<id>_api_url).then(json)` then `<id>_create(data)`.
6. `formatDatasets()` pads a copy of every dataset to `count($labels)` (`matchValues`; the datasets you hold are never
   modified) then JSON-encodes each `Dataset::format()`
   with `ConsoleTVs\Charts\Support\Json::encode()`, so `Raw` values (see `rawObject()`) stay unquoted JS. API endpoints return
   `$chart->api()` (alias of `formatDatasets()`) or, to also refresh labels, `$chart->apiWithLabels()`
   (`{"labels": [...], "datasets": ...}`; `<id>_unpack()` accepts both shapes).

JS globals contract (public, user JS depends on it): `window.<id>` (chart instance), `<id>_create`, `<id>_update(payload)`, `<id>_load`,
`<id>_onupdate`, `<id>_element`, `<id>_rendered`, `<id>_api_url`, `<id>_unpack`, `<id>_refresh(url?)` (all `var`, so they are also window properties), element ids `<id>` and `<id>_loader`.

## Blade component, Livewire and Inertia

- **Component**: `<x-charts::chart :chart="$chart" class="..." />` renders `charts::components.chart`: a
  `<div wire:ignore data-charts {{ $attributes }}>` (plus `charts::livewire` when Livewire is installed) around `container()` and `script()`. `container()`/`script()` stay unchanged.
  There is no `@chart` directive on purpose (a second way to do the same one-liner).
- **Live updates**: every script view defines `function <id>_update(payload)` (`payload = {labels?, datasets}`, the one
  library specific update path; `<id>_refresh()` fetches and calls it). `init.blade.php` adds a `window` listener for
  `charts:update` (`<id>_onupdate`, replaced on a script re-run) that calls `<id>_update(event.detail)` when
  `detail.id === <id>`. Livewire's `$this->dispatch('charts:update', ...$chart->updatePayload())` emits that event on
  `window` (verified in Livewire 4's JS: `dispatchEvent(window, name, params)`; a document listener would miss it), plain
  JS can `window.dispatchEvent(new CustomEvent('charts:update', {detail}))`. A new library must define `<id>_update`.
- **Stable ids**: a Livewire re-render builds a new chart object, so use `$chart->id('name')` (validated as a JS
  identifier, `InvalidArgumentException` otherwise). The chart must not be a public Livewire property.
- **`toArray()` contract** (`BaseChart` is `Arrayable` and `JsonSerializable`, so `json_encode($chart)` changed in 8.0):
  `library` (lower case, from the `<Lib>\Chart` class in the hierarchy), `type`, `id`, `labels` (`exportLabels()`, library
  shape), `datasets` (`formattedDatasets()`, what `formatDatasets()` encodes), `options` (`resolveOptions()`), `height`,
  `width`, `cdn` (pinned jsDelivr URL of the library major; update `LIBRARY_CDN` when a library major changes). No API URL,
  plugins or theme. `updatePayload()` is `{id, labels, datasets}`. **Raw values throw a `LogicException` with the path**
  (they are code, not data; the `{"__raw"}` marker alternative would need an `eval` in the front end). An empty
  `options` is `[]` in JSON.
- **Livewire pitfalls** (found in a real browser): Livewire 4 injects `<!--[if BLOCK]><![endif]-->` morph markers around
  `@if`/`@foreach` of views rendered in a component, which corrupts JavaScript (`<!--` is a line comment) unless the file
  has its own `<script>` tag. `init.blade.php` is included inside the script tag, so it declares itself script content
  with two PHP comments at its start and end; keep them. A morph never runs inserted `<script>`s; `charts::livewire`
  (a `morph.added` hook) does, for `[data-charts]` wrappers. `Support\LivewireHookInjector` (a `RequestHandled` listener
  registered by the provider when Livewire is installed, like Livewire's own `SupportAutoInjectedAssets`) injects the hook before
  `</body>` of full-page responses containing `wire:snapshot`, so a first chart that arrives late works; config
  `charts.livewire.inject` (default true) turns it off, a manual `@include('charts::livewire')` stays valid.
- Tests: `tests/Feature/ComponentTest.php`, `LivewireTest.php` (Livewire is require-dev only), `InertiaPayloadTest.php`
  (PHP writes `toArray()` JSON, `tests/js/render-chart.js` draws it with real Chart.js and ECharts), and the live
  `charts:update` scenarios in `RealLibraryTest.php` / `tests/js/real.js`.

## Commands

```bash
composer install              # dev deps (Pest, Testbench, Larastan, Pint, Livewire)
composer test                 # Pest
UPDATE_SNAPSHOTS=1 composer test   # rewrite tests/__snapshots__/*.snap; then REVIEW git diff
composer analyse              # PHPStan level 9 via Larastan, no baseline
composer lint                 # Pint, check only
composer lint:fix             # Pint, rewrite files
npm ci --prefix tests/js      # real JS libraries for tests/Feature/RealLibraryTest.php (skipped locally without it, required in CI)
npx --prefix tests/js playwright install chromium firefox webkit   # once, for the e2e tests
npm run e2e --prefix tests/js # Playwright in Chromium, Firefox and WebKit against the Testbench workbench (testbench.yaml, workbench/); ~45 s; add `-- --project=firefox` for one browser
```

The e2e suite (`tests/js/e2e`) covers all eight libraries: plain page, API mode + `<id>_refresh()`, `charts:update`, a
script run twice, view transitions, and Livewire 4 (dispatched update, morph, `wire:navigate`, a chart inserted later).
Any console error fails a test. Details and how to debug: `.claude/skills/charts-testing/SKILL.md`.

Single CI combination locally, e.g. Laravel 12 on PHP 8.3:
`composer require --dev "laravel/framework:12.*" "orchestra/testbench:10.*" --no-update && composer update && composer test`
(do not commit the resulting `composer.json` change).

## Branches

`main` is the 8.x development line (`composer.json` aliases `dev-main` to `8.x-dev`). `6.x` is the maintenance branch
of the previous major: security and bug fixes only, and PRs for it target `6.x`, not `main`. Both branches run CI.
There is no 7.x on purpose: an old, pulled "Chartisan" 7 release still carries `^7` constraints in the wild, so the
number stays unused. Never name a release or a `@deprecated` tag 7.0.

## CI

`.github/workflows/tests.yml` runs `tests` (PHP 8.3-8.5 x Laravel 12-13, plus one prefer-lowest on 8.3 + Laravel 12), `phpstan`, `pint`, `e2e` (Playwright, one job per browser: Chromium, Firefox, WebKit; PHP 8.4, latest Laravel; uploads the report on failure), `docs-build` (generated pages up to date, `astro check`, build with strict internal link validation, axe accessibility pass), `docs-links-external` (lychee, report only, not required) and
the aggregate `ci-passed` job. `ci-passed` must be green; it is the required check for branch protection. A PR is not done
until it is.

## Backward compatibility rules

This package is a dependency of many apps. Treat it as a stable public API. 8.0.0 is the one deliberate break
(typing, removed C3 and `Balping` aliases, fixed bugs); every break is listed in `UPGRADE.md`. From 8.0.0 on, a break
needs the next major, and any intended break goes into `UPGRADE.md` in the same PR.

- No breaking change outside a major version. That includes method signatures, default options, rendered HTML/JS,
  JS global names, and view names/paths (apps publish and override views).
- Public properties ARE API (`id`, `datasets`, `labels`, `options`, `plugins`, `pluginsViews`, `container`, `script`,
  `type`, `api_url`, `loader`, `loaderColor`, `height`, `width`, `scriptAttributes`, and library ones such as `theme`,
  `keepType`, `special_datasets`). Do not rename or retype them, even where naming is inconsistent.
- Everything in `src/` is natively typed under `declare(strict_types=1)`: typed properties, parameter and return types
  (fluent methods return `static`, `container()`/`script()` return `View|static`). Do not add untyped public API.
- Rendering changes show up in `tests/__snapshots__/render/`. A snapshot diff on an unrelated change means you changed
  behavior. A bug fix that changes output needs a regression test (see `tests/Unit/FixesTest.php`) and a note in `CHANGELOG.md`
  (and in `UPGRADE.md` when callers can notice).
- Never add a GPL dependency to `require`: the package is MIT. Never put untrusted input in a `Raw`/`rawObject()`.
- Keep the `composer.json` `require` constraints as they are unless the PR is explicitly about supported versions. PHP 8.3+ features (typed class constants, `#[\Override]`) are fine where they help.

## Documentation rules

Documentation is part of the change, not an afterthought. `tests/Arch/DocumentationTest.php` (part of `composer test`)
fails CI on the mechanical rules below; the rest is review.

- Every class, trait, method, property and constant in `src/` has a docblock, private and protected included.
  Prose (the text before `Example:` or the first `@tag`) needs at least 20 words for a class or trait and 10 for a member.
  Write what it does, why it exists, inputs and outputs (empty/null behavior, mutation), exceptions, edge cases and
  pitfalls, and link related symbols with `[name()]` / `@see`. A sentence that restates the name is not documentation.
- Every PUBLIC method and public property has an `Example:` section: the word on its own line, a blank line, then a
  realistic snippet indented by four spaces. Examples must be correct, deterministic and use the library's real
  option names. The test has an allow-list for truly trivial cases; it is empty, keep it that way.
- `@param` names must match the real parameters, and every parameter needs one. Fluent methods are `@return static`;
  class-name properties are `@var class-string<...>`, never `object`. Details and a good/bad pair:
  `.claude/skills/charts-code-style/SKILL.md`.
- Each folder under `src/` has a `README.md` (purpose, core concepts, usage, caveats). Update it when behavior
  changes. Update the docs your change makes stale in the same PR.
- Blade views start with a `{{-- --}}` comment listing `$chart` and the JS globals they define; snapshots must stay
  byte identical.
- Inline comments explain a non obvious *why*. No dead or commented-out code. No `dd`, `dump`, `var_dump`, `ray` in
  `src/` (an arch test fails on them).
- Documentation changes must not change behavior: public API, signatures, types and `tests/__snapshots__/` stay as
  they are, unless the PR is about that.
- Test helpers (`tests/Pest.php`, `tests/Support/`) are documented the same way, and every test file starts with a short
  comment on what it covers.

## Documentation website

`docs/` is the public documentation (the maintainer hosts it; `DOCS_SITE_URL` defaults to `https://charts.erik.cat`).
Keep it in step with the code in the same PR:

- **New or changed library** (see the adding-library skill): add or update `docs/src/content/docs/libraries/<lib>.md` and
  the library tables of the overview, configuration, introduction, creating charts, Inertia and home pages.
- **New or changed fluent helper**: write the docblock well (first sentence, `Example:` whose first line calls the method).
  The helper tables of the library pages are GENERATED from `src/Features` by `docs/scripts/generate.mjs`; run
  `npm run generate --prefix docs` and commit the result. Never edit between the `generated:` markers by hand.
- **Behavior, API or JS-global change**: update the hand written guides under `docs/src/content/docs/guides` and
  `integrations`, and `CHANGELOG.md` / `UPGRADE.md` as always. The changelog, upgrade and security PAGES are generated from
  those root files; do not edit the generated copies.
- **Docs only for 8.x**. The 6.x tree (`docs/src/content/docs/v6`) is a frozen snapshot of the maintenance line: touch it
  only to correct an error or when a 6.x release changes behavior (its helper tables are regenerated with
  `CHARTS_6X_ROOT=<checkout of 6.x> npm run generate --prefix docs`).
- Check locally: `cd docs && npm ci && npm run generate:check && npm run check && npm run build && npm run a11y`. The
  build validates every internal link strictly. CI job `docs-build` runs the same and is part of `ci-passed`; the
  `docs-links-external` job (lychee) is report only.
- The docs mention the version rules (no 7.x, supported versions) on the Versions page and the security policy on the
  Security page; update them with `SECURITY.md` / this file when the policy changes.

## Skills

- `.claude/skills/charts-architecture/SKILL.md`: how the pieces fit together.
- `.claude/skills/charts-code-style/SKILL.md`: conventions observed in the code, Pint config.
- `.claude/skills/charts-adding-library-or-feature/SKILL.md`: add a library or a fluent method.
- `.claude/skills/charts-testing/SKILL.md`: test layout, snapshots, running the CI matrix locally.
