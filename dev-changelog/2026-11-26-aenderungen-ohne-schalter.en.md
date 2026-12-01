# Changes that also apply while the booster is off

*Deutsche Fassung: [2026-11-26-aenderungen-ohne-schalter.md](2026-11-26-aenderungen-ohne-schalter.md)*

- **Date:** 2026-11-26
- **Branch:** `booster/index-availability`
- **Commit(s):** `git log -- dev-changelog/2026-11-26-aenderungen-ohne-schalter.en.md`
- **Type:** Bug fix, feature
- **Note:** Added retroactively on 2026-11-26 for work done before the developer changelog existed.

## Why

Testing large instances showed problems outside of the booster: double bookings from concurrent requests or double clicks, cache entries with views of the wrong roles, full scans in `getForUser()`. These changes are deliberately independent of the switch; details: `design/booster-aenderungen-bestehender-dateien.en.md`.

## What

- `CustomPostType\Booking::withItemLock()`: `GET_LOCK` per item around the booking request (20 s); without lock support in the database it works as before.
- `includes/Public.php`: the booking form is submitted only once.
- `Service\Cache`: role context in the cache key, `withoutCache()`.
- `Repository\Booking::getForUser()` loads candidates instead of all bookings; `BookingRuleApplied` loads only own unconfirmed bookings.
- Fixes: `<span class='is-locked'>`, pickup instructions without whitespace (template and SCSS), text “Permanently available here”.

## Affected files

| File | Status | Purpose |
|---|---|---|
| `src/Wordpress/CustomPostType/{Booking,Timeframe,CustomPostType,Item,Location}.php` | changed | lock, check in `withoutBooster()`, redirect after the check |
| `src/Service/{Cache,BookingRuleApplied}.php`, `src/Model/Booking.php`, `includes/Public.php` | changed | see above |
| `templates/location-calendar-header.php`, `assets/public/sass/partials/_lists.scss` | changed | pickup instructions |

## Downgrade

No new data, no change to postmeta. A downgrade simply removes the code. **Exception to “switch off = original behaviour”:** these changes deliberately always apply (lock, double-click protection, cache key); they are listed in `design/booster-aenderungen-bestehender-dateien.en.md` section 1 as “also active with the booster off”. For an upstream PR they should be split into own branches.

## Tests

`tests/php/Wordpress/CustomPostType/{BookingItemLockTest,BookingTest}.php`, `Service/Booster/CacheRoleContextTest.php`, `Repository/BookingTest.php`, `View/CalendarTest.php`.

## References

`design/booster-aenderungen-bestehender-dateien.en.md`
