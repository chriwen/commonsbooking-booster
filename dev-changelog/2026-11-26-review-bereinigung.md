# Review-Bereinigung: Duplikate und Aus-Schalter

*English version: [2026-11-26-review-bereinigung.en.md](2026-11-26-review-bereinigung.en.md)*

- **Datum:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-review-bereinigung.md`
- **Art:** Refactoring
- **Hinweis:** Entstanden am 2026-11-26.

## Warum

Code-Review des Booster-Branchs vom 26.11.2026 (Orientierung am bestehenden Code, doppelte Hilfsfunktionen, Verhalten bei ausgeschaltetem Schalter).

## Was

- `Indexer::touch()` merkt Posts nur, wenn die Hooks registriert sind: `Model\Booking::cancel()` löst ohne Booster keinen `get_option`-Zugriff mehr aus.
- `Repository\Index::placeholders()` ersetzt sechs gleiche `array_fill`-Zeilen für `IN (...)`-Listen (Guard, Diagnostics, Backfill, Verifier, Timeframe).
- `Availability::daysBetween()` ersetzt die dreifache Tagesversatz-Rechnung (`Store`, `Reader`).
- `Store::query()` ersetzt das doppelte SQL in `preload()` und `loadWithSlots()`.
- `Repository\Timeframe::getByAuthor()`: Post-Typen als Platzhalter statt `esc_sql`; `NO_END_TIMESTAMP` statt `3000000000`.
- `Verifier::verify()`: Stichprobe in PHP gezogen statt `ORDER BY RAND()`.
- Uninstall-Hook: `Booster::purge()` beim Löschen des Plugins (`includes/Plugin.php`).
- Rohes SQL auf den Indextabellen aus `Calculator`, `SlotReader`, `AccessProfile`, `Maintenance` und `Repository\AssignedTimeframes` nach `Repository\Index` verschoben (`hasRoleLimit`, `findRestrictionIds`, `findBookablePairs`, `findBookableRowsOfItems`, `findRoleLimitedTimeframes`).
- Inline-CSS und -JS nach `assets/admin` (`_booster.scss`, `_assigned-timeframes.scss`, `js/src/booster-setup.js`, in `admin.scss` eingebunden): Admin-Assets müssen neu gebaut werden (`npm run dist`).
- `SettingsView::formatPeriod()` nutzt `Helper::FormattedDate()`; `Diagnostics` nutzt Konstanten statt Textliteralen für Post-Typ und Meta-Schlüssel.

## Betroffene Dateien

| Datei | Status | Zweck der Änderung |
|---|---|---|
| `src/Service/Index/Indexer.php`, `src/Repository/{Index,Timeframe,Booking}.php`, `src/Service/Availability/{Availability,Store,Reader}.php`, `src/Service/Booster/{Guard,Diagnostics,SettingsView}.php`, `src/Service/Index/{Backfill,Verifier}.php` | geändert | siehe oben |

## Downgrade

Reiner Code, keine Daten. Verhalten bei ausgeschaltetem Schalter strenger am Original (keine Optionszugriffe aus `cancel()`). Neu: Uninstall-Hook löscht nur eigene Tabellen und Optionen. CSS/JS liegen nun in den gebauten Admin-Assets (nicht in Git).

## Tests

Lint und phpcs lokal; PHPUnit konnte in der Sitzung nicht laufen (Docker nicht gestartet) und ist vor dem Commit mit `/check` nachzuholen.

## Verweise

—
