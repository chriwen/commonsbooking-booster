# Timeframe index (`cb_index`, `cb_index_rel`)

*Deutsche Fassung: [2026-11-26-index-zeitrahmen.md](2026-11-26-index-zeitrahmen.md)*

- **Date:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-index-zeitrahmen.en.md`
- **Type:** Feature, performance
- **Note:** Added retroactively on 2026-11-26 for work done before the developer changelog existed.

## Why

Queries for timeframes, bookings and restrictions scan `postmeta` completely (several joins on meta values). On large instances maps and lists take seconds. Decision and measurements: `design/timeframe-index.en.md`.

## What

- Own tables as a projection of the posts (period, type, status, item, location, author, roles); `Projector` writes, `Indexer` hooks into post and meta hooks, `Backfill` builds in the background (WP-Cron, lock), `Verifier` checks samples.
- `Repository\Index` bundles the reads; `Repository\Timeframe`, `Booking`, `Restriction`, `BookablePost` read from it as soon as `Index::isAvailable()`, otherwise the original queries run unchanged.
- WP-CLI: `wp commonsbooking index …` (status, rebuild, verify).

## Affected files

| File | Status | Purpose |
|---|---|---|
| `src/Service/Index/*` | new | Projector, Indexer, Backfill, Verifier, Schema, Cli |
| `src/Repository/Index.php` | new | reads on the index, placeholder helper for IN lists |
| `src/Repository/{Timeframe,Booking,Restriction,BookablePost}.php` | changed | index path with fallback to the original query; changes marked with `@since 2.11.4 Booster:` |
| `src/Model/Item.php` | changed | `getClosestBooking()` loads only the candidates with the latest start |

## Downgrade

New tables with prefix, schema version in an own option. No change to postmeta. An older version ignores tables and options. Switch off: no hooks, no cron jobs; `Guard` detects changes made without the booster when switched on again. Cleanup: `wp commonsbooking booster purge`.

## Tests

`tests/php/Service/Index/{IndexerTest,TimeframeIndexParityTest}.php` (parity of index and original queries), `Fixtures/TimeframeVariants.php`.

## References

`design/timeframe-index.en.md`
