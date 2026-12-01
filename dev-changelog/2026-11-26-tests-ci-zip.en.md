# Tests, CI and slim plugin zip

*Deutsche Fassung: [2026-11-26-tests-ci-zip.md](2026-11-26-tests-ci-zip.md)*

- **Date:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-tests-ci-zip.en.md`
- **Type:** Tests, tooling
- **Note:** Added retroactively on 2026-11-26 for work done before the developer changelog existed.

## Why

The booster paths must be pinned against the original queries; the plugin zip should contain runtime files only.

## What

- CI: three additional PHPUnit runs (booster off, index off, availability off). PHPStan: WP-CLI classes ignored.
- `.distignore`: sources, source maps, `.po/.pot`, `design/`, `dev-changelog/`. Checked: the runtime only uses `.min` files (`Plugin.php`, `Public.php`: `vendor.js`, `public.min.js`).

## Affected files

| File | Status | Purpose |
|---|---|---|
| `.github/workflows/phpunit.yml`, `phpstan*.neon` | changed | CI matrix, analysis |
| `.distignore` | changed | zip contents |
| `tests/**` | new/changed | parity, snapshot and booster tests |
| `languages/*` | changed (generated) | new texts |

## Downgrade

No runtime code.

## Tests

See the test files; run with `dev-bench/phpunit/run-multi.sh`.

## References

`TECHNICAL.md`
