# Booster-Schalter, Guard, Diagnose und Einstellungsseite

*English version: [2026-11-26-booster-schalter-verwaltung.en.md](2026-11-26-booster-schalter-verwaltung.en.md)*

- **Datum:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-booster-schalter-verwaltung.md`
- **Art:** Feature, Werkzeuge
- **Hinweis:** Nachträglich angelegt am 2026-11-26 für Arbeit, die vor Einführung des Developer-Changelogs entstand.

## Warum

Index und Vorberechnung sollen mit einem gemeinsamen Schalter (standardmäßig aus) bedienbar, überwachbar und rückstandsfrei entfernbar sein. Entwurf: `design/booster.md`.

## Was

- `Booster`: Schalter (Einstellung, Filter `commonsbooking_booster_enabled`), Zustand, `withoutBooster()`, `purge()`.
- `Guard`: erkennt Änderungen, die ohne Booster passierten (Version, Posts), und stößt den Neuaufbau an. `Diagnostics`: Statusübersicht, letzte Buchungen, Prüfungen.
- `SettingsView`: Einstellungsseite und Dashboard-Spalte; WP-CLI `wp commonsbooking booster …`.

## Betroffene Dateien

| Datei | Status | Zweck der Änderung |
|---|---|---|
| `src/Service/Booster/*` | neu | Schalter, Guard, Diagnose, Einstellungsseite, Cli |
| `src/Plugin.php`, `includes/OptionsArray.php`, `commonsbooking.php` | geändert | Booster starten, Einstellung, Version `2.11.4-beta.5` |
| `templates/dashboard-index.php` | geändert | Spalte mit dem Booster-Status (nur Administratoren) |

## Downgrade

Nur eigene Option und eigene Tabellen. Schalter aus: `init()` registriert keine Hooks der Teilsysteme, keine Cron-Jobs. `Indexer::touch()` ist ohne Hooks wirkungslos, damit `Model\Booking::cancel()` ohne Booster keine Option liest (siehe Eintrag `review-bereinigung`). Aufräumen über `wp commonsbooking booster purge` oder beim Löschen des Plugins (Uninstall-Hook).

## Tests

`tests/php/Service/Booster/{BoosterTest,SetupTest,DiagnosticsTest}.php`.

## Verweise

`design/booster.md`, `design/technische-referenz-booster.md`
