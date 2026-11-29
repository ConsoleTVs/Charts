## What and why

<!-- What does this change, and why? Link the issue: Fixes #123 -->

## Checklist

- [ ] Target branch is right: features and 8.x fixes go to `main`, fixes for 6.x go to `6.x`
- [ ] Tests added or updated (`composer test`; a regression test for a bug fix)
- [ ] `composer analyse` and `composer lint` pass
- [ ] Documentation updated: docblocks, `src/*/README.md`, `docs/` pages (run `npm run generate --prefix docs` when helpers changed)
- [ ] `CHANGELOG.md` has an entry under `[Unreleased]` for user-visible changes
- [ ] Breaking change? It needs a major version and an entry in `UPGRADE.md`, otherwise it is not accepted
