# Metabox “Assigned timeframes”

*Deutsche Fassung: [2026-11-26-zugeordnete-zeitrahmen.md](2026-11-26-zugeordnete-zeitrahmen.md)*

- **Date:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-zugeordnete-zeitrahmen.en.md`
- **Type:** Feature
- **Note:** Added retroactively on 2026-11-26 for work done before the developer changelog existed.

## Why

The item and location editors did not show which timeframes and restrictions apply. Design: `design/zugeordnete-zeitrahmen.md` (German only).

## What

- Metabox in first position, grouped by counterpart (location or item), with hints for entries without effect for “all”/category.
- Info box in the timeframe editor listing timeframes of the same item/location combination.

## Affected files

| File | Status | Purpose |
|---|---|---|
| `src/Repository/AssignedTimeframes.php` | new | data of the metabox (reads the index, otherwise original queries) |
| `src/View/Admin/AssignedTimeframes.php` | new | output of the metabox |
| `src/Wordpress/CustomPostType/{Item,Location,Timeframe}.php` | changed | register the metabox |

## Downgrade

Display only, no data.

## Tests

`tests/php/Repository/AssignedTimeframesTest.php`, `tests/php/View/AssignedTimeframesViewTest.php`.

## References

`design/zugeordnete-zeitrahmen.md`
