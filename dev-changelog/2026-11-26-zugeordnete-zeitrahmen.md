# Metabox „Zugeordnete Zeitrahmen“

*English version: [2026-11-26-zugeordnete-zeitrahmen.en.md](2026-11-26-zugeordnete-zeitrahmen.en.md)*

- **Datum:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-zugeordnete-zeitrahmen.md`
- **Art:** Feature
- **Hinweis:** Nachträglich angelegt am 2026-11-26 für Arbeit, die vor Einführung des Developer-Changelogs entstand.

## Warum

Im Editor von Artikeln und Standorten war nicht sichtbar, welche Zeitrahmen und Einschränkungen gelten. Entwurf: `design/zugeordnete-zeitrahmen.md`.

## Was

- Metabox an erster Stelle, gruppiert nach Gegenstück (Standort bzw. Artikel), mit Hinweisen zu nicht wirksamen Einträgen bei „alle“/Kategorie.
- Infobox im Zeitrahmen-Editor mit Zeitrahmen derselben Artikel/Standort-Kombination.

## Betroffene Dateien

| Datei | Status | Zweck der Änderung |
|---|---|---|
| `src/Repository/AssignedTimeframes.php` | neu | Daten der Metabox (liest den Index, sonst Originalabfragen) |
| `src/View/Admin/AssignedTimeframes.php` | neu | Ausgabe der Metabox |
| `src/Wordpress/CustomPostType/{Item,Location,Timeframe}.php` | geändert | Metabox registrieren |

## Downgrade

Nur Anzeige, keine Daten.

## Tests

`tests/php/Repository/AssignedTimeframesTest.php`, `tests/php/View/AssignedTimeframesViewTest.php`.

## Verweise

`design/zugeordnete-zeitrahmen.md`
