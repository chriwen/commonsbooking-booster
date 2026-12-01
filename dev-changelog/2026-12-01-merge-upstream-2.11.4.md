# Upstream 2.11.4 in die Basis übernommen

*English version: [2026-12-01-merge-upstream-2.11.4.en.md](2026-12-01-merge-upstream-2.11.4.en.md)*

- **Datum:** 2026-12-01
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-12-01-merge-upstream-2.11.4.md`
- **Art:** Werkzeuge (Merge von `origin/master`, Stand 2.11.4 plus 3 Commits)

## Warum

Das Original hat am 01.12.2026 die Version 2.11.4 veröffentlicht (86 Commits seit dem letzten Abgleich:
PHPStan-Level 6 mit Typangaben in den Docblöcken, Typen für Parameter und Rückgaben, Fehlerbehandlung beim
Buchungsmail-Versand, Schreibweisen). Die Basis muss darauf aufbauen, damit Feature-Branches und `booster2` auf dem
aktuellen Stand des Originals liegen.

## Was

- `origin/master` per Merge-Commit übernommen (kein Rebase: die Basis ist im Fork veröffentlicht, so ist kein
  Force-Push nötig).
- Konflikte in 16 Dateien gelöst. Fast alle waren Docblock-Konflikte: Das Original hat Typangaben ergänzt, der Fork
  hatte an denselben Stellen seine `@since 2.11.4 Booster: …`-Hinweise. Gelöst durch beides: Typen des Originals und
  Booster-Hinweis.
- Echte Code-Konflikte:
  - `Wordpress\CustomPostType\Booking::handleFormRequest()` hat im Original den Rückgabetyp `void`; die Aufteilung in
    `processFormRequest()` und `redirectToBooking()` bleibt, `handleFormRequest()` ruft beide weiter auf.
  - `View\Calendar::renderItemLocationRow()` bekommt die Parametertypen des Originals und behält `?Reader $reader`
    sowie den Verzicht auf einen eigenen Cache-Eintrag; `mapDay()` erhält `: void`.
  - `Repository\Restriction`: der Fork flattet das Ergebnis schon im else-Zweig, die Zeile des Originals entfällt.
  - `Map\MapItemAvailable`: `markDays()` (Fork) ersetzt `markDaysInTimeframe()` weiterhin, Docblock mit den neuen
    Typen.
- Übersetzungen: `.pot` und `.po` per `msgcat --use-first` aus Original und Fork vereinigt (Original zuerst),
  `.mo` neu erzeugt. Die Referenzzeilen im `.pot` stimmen nach dem nächsten `wp i18n make-pot` wieder.
- PHPStan-Level 6 des Originals (`phpstan.neon`) gilt jetzt auch für den Booster-Code: fehlende Wertetypen in
  Docblöcken (`array<mixed>`, `array<int, string>` bei WP-CLI-Argumenten), `use stdClass` in `Model\Calendar`, die
  Baseline des Originals bleibt unverändert. Keine Verhaltensänderung.
- Plugin-Version 2.11.4 (vom Original).

## Betroffene Dateien

| Datei | Status | Zweck der Änderung |
|---|---|---|
| `commonsbooking.php`, `readme.txt`, `composer.*`, `package*.json`, `phpstan*.neon` u. a. | geändert (Original) | Version 2.11.4, Abhängigkeiten, PHPStan-Level 6 |
| `src/Model/{Calendar,Day,Map,Week}.php`, `src/Repository/{BookablePost,Booking,Restriction,Timeframe}.php`, `src/Service/Cache.php`, `src/Plugin.php`, `includes/Public.php`, `src/Map/MapItemAvailable.php`, `src/View/Calendar.php`, `src/Wordpress/CustomPostType/{Booking,CustomPostType}.php` | geändert | Konflikte gelöst: Typen des Originals + Booster-Hinweise |
| `src/Service/{Availability,Booster,Index}/*`, `src/Repository/{AssignedTimeframes,Index}.php`, `src/View/Admin/AssignedTimeframes.php` | geändert | nur Docblock-Typen für PHPStan-Level 6 |
| `languages/commonsbooking{.pot,-de_DE.po,-de_DE.mo}` | geändert (generiert) | Vereinigung aus Original und Fork |
| `tests/php/TemplateParserTest.php` | neu (Original) | Test des Originals |

## Downgrade

Nur Code und Übersetzungen, keine neuen Tabellen, Optionen oder Postmeta. Bestehende Daten werden nicht
umgeschrieben. Ausgeschalteter Booster verhält sich wie das Original 2.11.4 (Testlauf mit
`CB_USE_BOOSTER=0 CB_USE_INDEX=0 CB_USE_AVAILABILITY=0`).

## Tests

phpcbf ohne Befund, PHPStan (Level 6) ohne Fehler, PHPUnit: 664 Tests, 15850 Assertions, grün (Booster an).
