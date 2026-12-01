# Upstream 2.11.4 merged into the base

*Deutsche Fassung: [2026-12-01-merge-upstream-2.11.4.md](2026-12-01-merge-upstream-2.11.4.md)*

- **Date:** 2026-12-01
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-12-01-merge-upstream-2.11.4.en.md`
- **Type:** tooling (merge of `origin/master`, 2.11.4 plus 3 commits)

## Why

The original published version 2.11.4 on 2026-12-01 (86 commits since the last sync: PHPStan level 6 with docblock
types, parameter and return types, error handling when sending booking mails, wording). The base has to build on it so
that the feature branches and `booster2` are on the current state of the original.

## What

- `origin/master` merged with a merge commit (no rebase: the base is published in the fork, so no force push is needed).
- Conflicts resolved in 16 files. Almost all were docblock conflicts: the original added types, the fork had its
  `@since 2.11.4 Booster: …` notes at the same places. Resolved by keeping both.
- Real code conflicts:
  - `Wordpress\CustomPostType\Booking::handleFormRequest()` has return type `void` in the original; the split into
    `processFormRequest()` and `redirectToBooking()` stays, `handleFormRequest()` still calls both.
  - `View\Calendar::renderItemLocationRow()` gets the parameter types of the original and keeps `?Reader $reader` and
    the missing own cache item; `mapDay()` gets `: void`.
  - `Repository\Restriction`: the fork already flattens the result in the else branch, the line of the original is dropped.
  - `Map\MapItemAvailable`: `markDays()` (fork) still replaces `markDaysInTimeframe()`, docblock with the new types.
- Translations: `.pot` and `.po` merged with `msgcat --use-first` (original first), `.mo` regenerated. Reference lines
  in the `.pot` are correct again after the next `wp i18n make-pot`.
- PHPStan level 6 of the original (`phpstan.neon`) now applies to the booster code too: missing value types in
  docblocks (`array<mixed>`, `array<int, string>` for WP-CLI arguments), `use stdClass` in `Model\Calendar`; the
  baseline of the original is unchanged. No change in behaviour.
- Plugin version 2.11.4 (from the original).

## Affected files

| File | Status | Purpose |
|---|---|---|
| `commonsbooking.php`, `readme.txt`, `composer.*`, `package*.json`, `phpstan*.neon` etc. | changed (original) | version 2.11.4, dependencies, PHPStan level 6 |
| `src/Model/{Calendar,Day,Map,Week}.php`, `src/Repository/{BookablePost,Booking,Restriction,Timeframe}.php`, `src/Service/Cache.php`, `src/Plugin.php`, `includes/Public.php`, `src/Map/MapItemAvailable.php`, `src/View/Calendar.php`, `src/Wordpress/CustomPostType/{Booking,CustomPostType}.php` | changed | conflicts resolved: types of the original + booster notes |
| `src/Service/{Availability,Booster,Index}/*`, `src/Repository/{AssignedTimeframes,Index}.php`, `src/View/Admin/AssignedTimeframes.php` | changed | docblock types only, for PHPStan level 6 |
| `languages/commonsbooking{.pot,-de_DE.po,-de_DE.mo}` | changed (generated) | union of original and fork |
| `tests/php/TemplateParserTest.php` | new (original) | test of the original |

## Downgrade

Code and translations only, no new tables, options or postmeta. Existing data is not rewritten. With the booster
switched off the behaviour is that of the original 2.11.4 (test run with
`CB_USE_BOOSTER=0 CB_USE_INDEX=0 CB_USE_AVAILABILITY=0`).

## Tests

phpcbf clean, PHPStan (level 6) without errors, PHPUnit: 664 tests, 15850 assertions, green (booster on).
