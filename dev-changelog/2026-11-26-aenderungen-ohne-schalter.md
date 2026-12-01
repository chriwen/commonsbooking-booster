# Änderungen, die auch bei ausgeschaltetem Booster wirken

*English version: [2026-11-26-aenderungen-ohne-schalter.en.md](2026-11-26-aenderungen-ohne-schalter.en.md)*

- **Datum:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-aenderungen-ohne-schalter.md`
- **Art:** Fehlerbehebung, Feature
- **Hinweis:** Nachträglich angelegt am 2026-11-26 für Arbeit, die vor Einführung des Developer-Changelogs entstand.

## Warum

Beim Test großer Instanzen zeigten sich Fehler und Engpässe außerhalb des Boosters: doppelte Buchungen durch gleichzeitige Anfragen oder Doppelklick, Zwischenspeicher mit Ansichten falscher Rollen, Vollscans in `getForUser()`. Diese Änderungen sind bewusst unabhängig vom Schalter; Einzelheiten und Begründung: `design/booster-aenderungen-bestehender-dateien.md`.

## Was

- `CustomPostType\Booking::withItemLock()`: `GET_LOCK` je Artikel um die Buchungsanfrage (20 s); ohne Lock-Unterstützung der Datenbank wie bisher.
- `includes/Public.php`: Buchungsformular wird nur einmal abgesendet.
- `Service\Cache`: Rollenkontext im Cache-Schlüssel, `withoutCache()`.
- `Repository\Booking::getForUser()` lädt Kandidaten statt aller Buchungen; `BookingRuleApplied` lädt nur eigene unbestätigte Buchungen.
- Korrekturen: `<span class='is-locked'>`, Abholhinweise ohne Leerraum (Template und SCSS), Text „Hier dauerhaft verfügbar“.

## Betroffene Dateien

| Datei | Status | Zweck der Änderung |
|---|---|---|
| `src/Wordpress/CustomPostType/{Booking,Timeframe,CustomPostType,Item,Location}.php` | geändert | Sperre, Prüfung in `withoutBooster()`, Weiterleitung erst nach der Prüfung |
| `src/Service/{Cache,BookingRuleApplied}.php`, `src/Model/Booking.php`, `includes/Public.php` | geändert | siehe oben |
| `templates/location-calendar-header.php`, `assets/public/sass/partials/_lists.scss` | geändert | Abholhinweise |

## Downgrade

Keine neuen Daten, keine Änderung an Postmeta. Ein Downgrade entfernt einfach den Code. **Ausnahme von „Schalter aus = Originalverhalten“:** diese Änderungen wirken bewusst immer (Sperre, Doppelklick-Schutz, Cache-Schlüssel); sie sind in `design/booster-aenderungen-bestehender-dateien.md` Abschnitt 1 als „wirkt auch bei ausgeschaltetem Booster“ geführt. Für ein Upstream-PR sollten sie als eigene Branches abgetrennt werden.

## Tests

`tests/php/Wordpress/CustomPostType/{BookingItemLockTest,BookingTest}.php`, `Service/Booster/CacheRoleContextTest.php`, `Repository/BookingTest.php`, `View/CalendarTest.php`.

## Verweise

`design/booster-aenderungen-bestehender-dateien.md`
