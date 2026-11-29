# Contributing to Charts

Thanks for helping. This guide is the short version; the published one is on the
[documentation site](https://charts.erik.cat/project/contributing/). By taking part you agree to the
[Code of Conduct](CODE_OF_CONDUCT.md). Please report vulnerabilities privately, as described in
[SECURITY.md](SECURITY.md), and not in a public issue.

Open an issue (or a discussion in an existing one) before working on anything bigger than a fix, so the direction is
agreed before you write code.

## Branches

| Change | Target branch |
| --- | --- |
| New features and fixes for 8.x | `main` |
| Security and bug fixes for 6.x | `6.x` |

`main` and `6.x` are protected: a pull request and a green `ci-passed` check are required. Never use 7.x in a branch,
tag or `@deprecated` note: the number is skipped on purpose (see the
[Versions page](https://charts.erik.cat/project/versions/)).

## Development setup

You need PHP 8.3+ and Composer. Node.js is only needed for the JavaScript tests and the docs.

```bash
composer install
composer test         # Pest + Orchestra Testbench (snapshots in tests/__snapshots__)
composer analyse      # PHPStan level 9 (Larastan), no baseline
composer lint         # Pint, check only; `composer lint:fix` rewrites files
```

`UPDATE_SNAPSHOTS=1 composer test` rewrites the render snapshots. Review the diff: a snapshot change on an unrelated
edit means you changed behavior.

### Real library and end-to-end tests

`tests/js` holds the real charting libraries and the Playwright suite. The tests in `tests/Feature/RealLibraryTest.php`
are skipped locally until you install them; CI requires them.

```bash
npm ci --prefix tests/js
npx --prefix tests/js playwright install chromium firefox webkit   # once
npm run e2e --prefix tests/js                                       # all browsers, about 45 seconds
npm run e2e --prefix tests/js -- --project=firefox                  # one browser
```

The e2e tests run against the Testbench workbench (`testbench.yaml`, `workbench/`). Any console error fails a test.

### Documentation site

The docs live in `docs/` (Astro Starlight, Node version in `docs/.nvmrc`):

```bash
cd docs
npm ci
npm run dev                                                          # http://localhost:4321
npm run generate:check && npm run check && npm run build && npm run a11y   # what CI runs
```

Helper tables, the changelog, security and upgrade pages are generated from the PHP docblocks and the root documents.
Edit those sources and run `npm run generate --prefix docs`, never the generated copy. See
[`docs/README.md`](docs/README.md).

## Rules

- **Docs with code.** A change ships with the documentation it affects, in the same pull request: docblocks (every symbol
  in `src/`, with an `Example:` on every public method; `tests/Arch/DocumentationTest.php` enforces the mechanical
  part), the `src/*/README.md` of the folder, and the pages under `docs/`.
- **No breaking change outside a major version.** Method signatures, public properties, default options, rendered
  HTML/JS, JavaScript global names and view names are API. An intended break goes into `UPGRADE.md` in the same PR.
- **Tests.** A behavior change or bug fix needs a test (a regression test for a fix, a snapshot for a rendering
  change).
- **Changelog.** User-visible changes get an entry under `## [Unreleased]` in `CHANGELOG.md`.
- **New library or helper:** follow `.claude/skills/charts-adding-library-or-feature/SKILL.md`, including the
  documentation page.
- Do not add a GPL dependency (the package is MIT) and keep the `require` constraints as they are unless the pull
  request is about supported versions.

`AGENTS.md` and `.claude/skills/` describe the architecture and conventions in more depth.

## Commits and pull requests

- Small, focused pull requests with a clear title in the imperative mood ("Fix script re-run in Turbo").
- Explain what changed and why; link the issue (`Fixes #123`).
- Make sure `composer test`, `composer analyse` and `composer lint` pass locally; CI also runs the PHP and Laravel
  matrix, the e2e tests in three browsers and the docs build.
- Fill in the pull request template and pick the right target branch.
