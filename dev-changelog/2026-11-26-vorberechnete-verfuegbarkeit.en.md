# Precomputed availability and access profiles

*Deutsche Fassung: [2026-11-26-vorberechnete-verfuegbarkeit.md](2026-11-26-vorberechnete-verfuegbarkeit.md)*

- **Date:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-vorberechnete-verfuegbarkeit.en.md`
- **Type:** Feature, performance
- **Note:** Added retroactively on 2026-11-26 for work done before the developer changelog existed.

## Why

Map and list views recompute the daily availability per item/location on every request. Design: `design/availability-precompute.en.md`, for role-restricted timeframes `design/role-restricted-availability.en.md`.

## What

- Table `cb_availability` per pair (day flags, generation `gen`); `Invalidator` raises `gen` on index changes, `Calculator` computes with the original code (`Calendar`), `Reader`/`SlotReader` only read current rows, otherwise live.
- Role-restricted pairs: `cb_availability_access` per access profile (`AccessProfile`, `AccessStore`), limited per pair, unused profiles are cleaned up.
- Shared core `CalendarWindow`/`DayFacts`/`DayStatus`/`Slots` extracted from `View\Calendar` and `Model\Calendar`; also used with the booster off (refactoring, pinned by snapshot tests).
- The booking check never reads derived data (`Booster::withoutBooster()`).

## Affected files

| File | Status | Purpose |
|---|---|---|
| `src/Service/Availability/*` | new | computation, storage, invalidation, reading, maintenance, access profiles, Cli |
| `src/View/Calendar.php`, `src/Model/{Calendar,Day,Week,Map}.php`, `src/Map/MapItemAvailable.php` | changed | shared core, restrictions loaded once per calendar, bundled loading for the map |

## Downgrade

New tables and options with prefix, no change to postmeta. With the booster off the calendar only uses the refactored core (same results, test `CalendarSnapshotTest`). Switching back and upgrading again: `Guard` recreates the rows (`gen`/`calc_version`).

## Tests

`tests/php/Service/Availability/*`, `tests/php/View/CalendarSnapshotTest.php` (+ `snapshots/calendar-core.json`), `Booster/TimeframeVariantsParityTest.php`.

## References

`design/availability-precompute.en.md`, `design/role-restricted-availability.en.md`
