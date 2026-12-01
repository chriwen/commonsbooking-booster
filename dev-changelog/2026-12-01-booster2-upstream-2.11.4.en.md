# booster2: base with upstream 2.11.4 merged

*Deutsche Fassung: [2026-12-01-booster2-upstream-2.11.4.md](2026-12-01-booster2-upstream-2.11.4.md)*

- **Date:** 2026-12-01
- **Branch:** `booster2`
- **Commit(s):** `git log -- dev-changelog/2026-12-01-booster2-upstream-2.11.4.en.md`
- **Type:** tooling, bug fix

## Why

`booster/index-availability` now contains the original 2.11.4 (see `2026-12-01-merge-upstream-2.11.4.en.md`).
`booster2` merges the base and is released as `booster2-beta4`.

## What

- Merge of `booster/index-availability`; conflicts only in `commonsbooking.php` (version 2.11.4), `BookingRule.php`
  (parameter type `array|bool $terms` of the original plus the fork's comment) and the translations (merged with
  `msgcat`, `.mo` regenerated).
- **Bug fix:** `OccupancyPlan::activeIds()` passed `null` as `$maxTimestamp` to `Timeframe::getInRange()`; the original
  2.11.4 now types the parameter as `int`, which would have raised a `TypeError`. It passes `0` ("no upper limit",
  `queryPosts()` treats 0 like null).
- PHPStan level 6 of the original for the occupancy plan and the statistics dashboard: missing value types in
  docblocks (`array<mixed>`, WP-CLI arguments), no change in behaviour.

## Affected files

| File | Status | Purpose |
|---|---|---|
| `src/Service/OccupancyPlan.php` | changed | `0` instead of `null` for `$maxTimestamp`, docblock types |
| `src/Service/Stats/*`, `src/View/Admin/Stats/*`, `src/View/Admin/OccupancyPlan.php`, `src/Service/BookingRule.php`, `src/Repository/Booking.php` | changed | docblock types for PHPStan level 6 |
| `languages/*` | changed (generated) | union of base and `booster2` |

## Downgrade

Code and translations only, no new tables, options or postmeta compared with `booster2-beta3`.

## Tests

phpcbf clean, PHPStan level 6 without errors, PHPUnit 728 tests, 16506 assertions, green.
