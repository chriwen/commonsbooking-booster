# booster2: Basis mit Upstream 2.11.4 übernommen

*English version: [2026-12-01-booster2-upstream-2.11.4.en.md](2026-12-01-booster2-upstream-2.11.4.en.md)*

- **Datum:** 2026-12-01
- **Branch:** `booster2`
- **Commit(s):** `git log -- dev-changelog/2026-12-01-booster2-upstream-2.11.4.md`
- **Art:** Werkzeuge, Fehlerbehebung

## Warum

`booster/index-availability` enthält jetzt das Original 2.11.4 (siehe `2026-12-01-merge-upstream-2.11.4.md`). `booster2`
zieht die Basis per Merge nach und erscheint als Release `booster2-beta4`.

## Was

- Merge von `booster/index-availability`; Konflikte nur in `commonsbooking.php` (Version 2.11.4), `BookingRule.php`
  (Parametertyp `array|bool $terms` des Originals plus Kommentar des Forks) und den Übersetzungen (per `msgcat`
  vereinigt, `.mo` neu erzeugt).
- **Fehlerbehebung:** `OccupancyPlan::activeIds()` übergab `null` als `$maxTimestamp` an `Timeframe::getInRange()`;
  das Original 2.11.4 typisiert den Parameter jetzt als `int`, das hätte einen `TypeError` ausgelöst. Es wird `0`
  übergeben („kein oberes Limit“, `queryPosts()` behandelt 0 wie null).
- PHPStan-Level 6 des Originals für Belegungsplan und Auswertungsdashboard: fehlende Wertetypen in Docblöcken
  (`array<mixed>`, WP-CLI-Argumente), keine Verhaltensänderung.

## Betroffene Dateien

| Datei | Status | Zweck |
|---|---|---|
| `src/Service/OccupancyPlan.php` | geändert | `0` statt `null` für `$maxTimestamp`, Docblock-Typen |
| `src/Service/Stats/*`, `src/View/Admin/Stats/*`, `src/View/Admin/OccupancyPlan.php`, `src/Service/BookingRule.php`, `src/Repository/Booking.php` | geändert | Docblock-Typen für PHPStan-Level 6 |
| `languages/*` | geändert (generiert) | Vereinigung aus Basis und `booster2` |

## Downgrade

Nur Code und Übersetzungen, keine neuen Tabellen, Optionen oder Postmeta gegenüber `booster2-beta3`.

## Tests

phpcbf ohne Befund, PHPStan Level 6 ohne Fehler, PHPUnit 728 Tests, 16506 Assertions, grün.
