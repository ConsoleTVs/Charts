---
title: Contributing
description: How to contribute to Charts - the branches, the commands, the documentation rules and where to open issues and pull requests.
sidebar:
  order: 6
---

Contributions are welcome on [GitHub](https://github.com/ConsoleTVs/Charts). Open an issue first for anything bigger than a
fix, so the direction is agreed before you write code.

## Branches

- `main` is 8.x. Features and fixes go here.
- `6.x` is the maintenance line: security and bug fixes only, and its pull requests target `6.x`.
- `main` is protected: a pull request and a green `ci-passed` check are required.

## Develop

```bash
composer install
composer test        # Pest
composer analyse     # PHPStan level 9 (Larastan)
composer lint        # Pint, check only (composer lint:fix rewrites)
npm ci --prefix tests/js    # the real JavaScript libraries for the end-to-end tests
npm run e2e --prefix tests/js
```

`UPDATE_SNAPSHOTS=1 composer test` rewrites the render snapshots; review the diff, because a snapshot change on an
unrelated edit means you changed behavior.

## Rules

- Everything in `src/` is natively typed and documented: a docblock on every symbol, an `Example:` on every public method.
  `tests/Arch/DocumentationTest.php` enforces the mechanical part.
- No breaking change outside a major version; an intended break goes into `UPGRADE.md` in the same PR.
- A behavior change needs a test and a `CHANGELOG.md` entry.
- New library or helper: follow the recipe in `.claude/skills/charts-adding-library-or-feature/SKILL.md`, **including a
  documentation page**.

## Documentation

This site lives in the `docs/` folder (Astro Starlight). The library helper tables, the changelog, the security policy and
the upgrade guide are generated from the source and the repository documents when the site is built, so edit the PHP
docblocks or the root files, not the generated pages. See `docs/README.md` for how to run it.
