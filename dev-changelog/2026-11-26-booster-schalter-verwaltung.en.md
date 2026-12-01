# Booster switch, guard, diagnostics and settings page

*Deutsche Fassung: [2026-11-26-booster-schalter-verwaltung.md](2026-11-26-booster-schalter-verwaltung.md)*

- **Date:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-booster-schalter-verwaltung.en.md`
- **Type:** Feature, tooling
- **Note:** Added retroactively on 2026-11-26 for work done before the developer changelog existed.

## Why

Index and precomputation should be controlled by one switch (off by default), observable and removable without leftovers. Design: `design/booster.en.md`.

## What

- `Booster`: switch (setting, filter `commonsbooking_booster_enabled`), state, `withoutBooster()`, `purge()`.
- `Guard`: detects changes made without the booster (version, posts) and triggers a rebuild. `Diagnostics`: status overview, latest bookings, checks.
- `SettingsView`: settings page and dashboard column; WP-CLI `wp commonsbooking booster …`.

## Affected files

| File | Status | Purpose |
|---|---|---|
| `src/Service/Booster/*` | new | switch, guard, diagnostics, settings page, Cli |
| `src/Plugin.php`, `includes/OptionsArray.php`, `commonsbooking.php` | changed | start the booster, setting, version `2.11.4-beta.5` |
| `templates/dashboard-index.php` | changed | column with the booster status (administrators only) |

## Downgrade

Only an own option and own tables. Switch off: `init()` registers no hooks of the subsystems, no cron jobs. `Indexer::touch()` does nothing without hooks, so `Model\Booking::cancel()` reads no option without the booster (see entry `review-bereinigung`). Cleanup via `wp commonsbooking booster purge` or when the plugin is deleted (uninstall hook).

## Tests

`tests/php/Service/Booster/{BoosterTest,SetupTest,DiagnosticsTest}.php`.

## References

`design/booster.en.md`, `design/technische-referenz-booster.en.md`
