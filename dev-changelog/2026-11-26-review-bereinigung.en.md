# Review cleanup: duplicates and off switch

*Deutsche Fassung: [2026-11-26-review-bereinigung.md](2026-11-26-review-bereinigung.md)*

- **Date:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-review-bereinigung.en.md`
- **Type:** Refactoring
- **Note:** Created on 2026-11-26.

## Why

Code review of the booster branch of 2026-11-26 (fit with the existing code, duplicate helpers, behaviour with the switch off).

## What

- `Indexer::touch()` only remembers posts while the hooks are registered: `Model\Booking::cancel()` no longer causes a `get_option` read without the booster.
- `Repository\Index::placeholders()` replaces six identical `array_fill` lines for `IN (...)` lists (Guard, Diagnostics, Backfill, Verifier, Timeframe).
- `Availability::daysBetween()` replaces the triple day-offset calculation (`Store`, `Reader`).
- `Store::query()` replaces the duplicate SQL in `preload()` and `loadWithSlots()`.
- `Repository\Timeframe::getByAuthor()`: post types as placeholders instead of `esc_sql`; `NO_END_TIMESTAMP` instead of `3000000000`.
- `Verifier::verify()`: sample drawn in PHP instead of `ORDER BY RAND()`.
- Uninstall hook: `Booster::purge()` when the plugin is deleted (`includes/Plugin.php`).
- Raw SQL on the index tables moved from `Calculator`, `SlotReader`, `AccessProfile`, `Maintenance` and `Repository\AssignedTimeframes` to `Repository\Index` (`hasRoleLimit`, `findRestrictionIds`, `findBookablePairs`, `findBookableRowsOfItems`, `findRoleLimitedTimeframes`).
- Inline CSS and JS moved to `assets/admin` (`_booster.scss`, `_assigned-timeframes.scss`, `js/src/booster-setup.js`, included in `admin.scss`): the admin assets must be rebuilt (`npm run dist`).
- `SettingsView::formatPeriod()` uses `Helper::FormattedDate()`; `Diagnostics` uses constants instead of literals for post type and meta keys.

## Affected files

| File | Status | Purpose |
|---|---|---|
| `src/Service/Index/Indexer.php`, `src/Repository/{Index,Timeframe,Booking}.php`, `src/Service/Availability/{Availability,Store,Reader}.php`, `src/Service/Booster/{Guard,Diagnostics,SettingsView}.php`, `src/Service/Index/{Backfill,Verifier}.php` | changed | see above |

## Downgrade

Code only, no data. With the switch off the behaviour is closer to the original (no option reads from `cancel()`). New: the uninstall hook only deletes own tables and options. CSS/JS now live in the built admin assets (not in Git).

## Tests

Lint and phpcs locally; PHPUnit could not run in the session (Docker not started) and must be run with `/check` before committing.

## References

—
