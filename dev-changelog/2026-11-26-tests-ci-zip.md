# Tests, CI und schlankes Plugin-Zip

*English version: [2026-11-26-tests-ci-zip.en.md](2026-11-26-tests-ci-zip.en.md)*

- **Datum:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-tests-ci-zip.md`
- **Art:** Tests, Werkzeuge
- **Hinweis:** Nachträglich angelegt am 2026-11-26 für Arbeit, die vor Einführung des Developer-Changelogs entstand.

## Warum

Die Booster-Pfade müssen gegen die Originalabfragen abgesichert sein; das Plugin-Zip soll nur Laufzeitdateien enthalten.

## Was

- CI: drei zusätzliche PHPUnit-Läufe (Booster aus, Index aus, Verfügbarkeit aus). PHPStan: WP-CLI-Klassen ignoriert.
- `.distignore`: Quellen, Source-Maps, `.po/.pot`, `design/`, `dev-changelog/`. Geprüft: Laufzeit nutzt nur `.min`-Dateien (`Plugin.php`, `Public.php`: `vendor.js`, `public.min.js`).

## Betroffene Dateien

| Datei | Status | Zweck der Änderung |
|---|---|---|
| `.github/workflows/phpunit.yml`, `phpstan*.neon` | geändert | CI-Matrix, Analyse |
| `.distignore` | geändert | Zip-Inhalt |
| `tests/**` | neu/geändert | Paritäts-, Snapshot- und Booster-Tests |
| `languages/*` | geändert (generiert) | neue Texte, Du-Form |

## Downgrade

Kein Laufzeitcode.

## Tests

Siehe Testdateien; Lauf über `dev-bench/phpunit/run-multi.sh`.

## Verweise

`TECHNICAL.md`
