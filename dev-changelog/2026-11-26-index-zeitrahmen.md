# Zeitrahmen-Index (`cb_index`, `cb_index_rel`)

*English version: [2026-11-26-index-zeitrahmen.en.md](2026-11-26-index-zeitrahmen.en.md)*

- **Datum:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-index-zeitrahmen.md`
- **Art:** Feature, Leistung
- **Hinweis:** Nachträglich angelegt am 2026-11-26 für Arbeit, die vor Einführung des Developer-Changelogs entstand.

## Warum

Abfragen nach Zeitrahmen, Buchungen und Einschränkungen scannen `postmeta` vollständig (mehrere Joins auf Meta-Werte). Bei großen Instanzen dauern Karten und Listen dadurch Sekunden. Entscheidung und Messungen: `design/timeframe-index.md`.

## Was

- Eigene Tabellen als Projektion der Posts (Zeitraum, Typ, Status, Artikel, Standort, Autor, Rollen); `Projector` schreibt, `Indexer` hängt sich an Post- und Meta-Hooks, `Backfill` baut im Hintergrund (WP-Cron, Sperre) auf, `Verifier` prüft stichprobenartig.
- `Repository\Index` bündelt die Lesezugriffe; `Repository\Timeframe`, `Booking`, `Restriction`, `BookablePost` lesen daraus, sobald `Index::isAvailable()`, sonst unverändert die Originalabfragen.
- WP-CLI: `wp commonsbooking index …` (status, rebuild, verify).

## Betroffene Dateien

| Datei | Status | Zweck der Änderung |
|---|---|---|
| `src/Service/Index/*` | neu | Projector, Indexer, Backfill, Verifier, Schema, Cli |
| `src/Repository/Index.php` | neu | Lesezugriffe auf den Index, Platzhalter-Helfer für IN-Listen |
| `src/Repository/{Timeframe,Booking,Restriction,BookablePost}.php` | geändert | Index-Pfad mit Fallback auf die Originalabfrage; Eingriffe mit `@since 2.11.4 Booster:` markiert |
| `src/Model/Item.php` | geändert | `getClosestBooking()` lädt nur die Kandidaten mit dem spätesten Start |

## Downgrade

Neue Tabellen mit Präfix, Schema-Version in eigener Option. Keine Änderung an Postmeta. Eine ältere Version ignoriert Tabellen und Optionen. Schalter aus: keine Hooks, keine Cron-Jobs; `Guard` erkennt Änderungen ohne Booster beim erneuten Einschalten. Aufräumen: `wp commonsbooking booster purge`.

## Tests

`tests/php/Service/Index/{IndexerTest,TimeframeIndexParityTest}.php` (Parität Index gegen Originalabfragen), `Fixtures/TimeframeVariants.php`.

## Verweise

`design/timeframe-index.md`
