# Vorberechnete Verfügbarkeit und Zugriffsprofile

*English version: [2026-11-26-vorberechnete-verfuegbarkeit.en.md](2026-11-26-vorberechnete-verfuegbarkeit.en.md)*

- **Datum:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-vorberechnete-verfuegbarkeit.md`
- **Art:** Feature, Leistung
- **Hinweis:** Nachträglich angelegt am 2026-11-26 für Arbeit, die vor Einführung des Developer-Changelogs entstand.

## Warum

Karten- und Listenansichten berechnen die Tagesverfügbarkeit je Artikel/Standort bei jedem Aufruf neu. Entwurf: `design/availability-precompute.md`, für rollenbeschränkte Zeitrahmen `design/role-restricted-availability.md`.

## Was

- Tabelle `cb_availability` je Paar (Tagesflags, Generation `gen`); `Invalidator` erhöht `gen` bei Änderungen im Index, `Calculator` berechnet über den Originalcode (`Calendar`), `Reader`/`SlotReader` lesen nur aktuelle Zeilen, sonst live.
- Rollenbeschränkte Paare: `cb_availability_access` je Zugriffsprofil (`AccessProfile`, `AccessStore`), begrenzt pro Paar, Aufräumen ungenutzter Profile.
- Gemeinsamer Kern `CalendarWindow`/`DayFacts`/`DayStatus`/`Slots` aus `View\Calendar` und `Model\Calendar` herausgelöst; läuft auch ohne Booster (Refactoring, durch Snapshot-Tests gesichert).
- Buchungsprüfung liest nie abgeleitete Daten (`Booster::withoutBooster()`).

## Betroffene Dateien

| Datei | Status | Zweck der Änderung |
|---|---|---|
| `src/Service/Availability/*` | neu | Berechnung, Speicher, Invalidierung, Lesen, Wartung, Zugriffsprofile, Cli |
| `src/View/Calendar.php`, `src/Model/{Calendar,Day,Week,Map}.php`, `src/Map/MapItemAvailable.php` | geändert | gemeinsamer Kern, Einschränkungen einmal je Kalender laden, gebündeltes Laden für die Karte |

## Downgrade

Neue Tabellen und Optionen mit Präfix, keine Änderung an Postmeta. Ohne Booster nutzt der Kalender nur den refaktorierten Kern (gleiche Ergebnisse, Test `CalendarSnapshotTest`). Zurückwechseln und erneutes Upgrade: `Guard` erzeugt die Zeilen neu (`gen`/`calc_version`).

## Tests

`tests/php/Service/Availability/*`, `tests/php/View/CalendarSnapshotTest.php` (+ `snapshots/calendar-core.json`), `Booster/TimeframeVariantsParityTest.php`.

## Verweise

`design/availability-precompute.md`, `design/role-restricted-availability.md`
