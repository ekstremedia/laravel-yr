# CLAUDE.md

`ekstremedia/laravel-yr`, a public Laravel package for weather from MET Norway (api.met.no): services, four
Blade cards, optional API routes and a demo page. Check changes with `composer test` and `composer format:test`.

## MET Norway's terms of service shape the code

https://api.met.no/doc/TermsOfService. Breaking them gets an application blocked.

- **Identification.** Every request carries the application's `YR_USER_AGENT`. It has no default, and
  `Support\UserAgent::ensure()` refuses a blank or placeholder value. Call it before anything that can send a
  request, outside any `catch`, and never at construction: applications build these services at boot or by
  injection without calling them.
- **Coordinates** have at most 4 decimals.
- **Caching.** Every MET request goes through `Support\MetCache` (served until `Expires`, then
  `If-Modified-Since`; failures are not cached). Geocoding (OpenStreetMap Nominatim) is cached for 7 days.
- **Tests never call MET or Nominatim.** `tests/TestCase.php` hands the Guzzle services a client from
  `tests/Support/FakeApis.php` and forbids stray requests on Laravel's HTTP client; `FakeApis::sunrise()` fakes
  the sun and moon. `tests/Defaults` sees the package as an application gets it, with nothing configured.

## Choices to keep

- The API routes and `/yr` are off by default: they are public and have no rate limit.
- Views load nothing from other hosts and need no JavaScript (an application may already run Alpine).
- Cards show times in the application's timezone; an explicit `offset` keeps MET's.
- Applications inject their own Guzzle client into `YrWeatherService`, with their own `base_uri`, so the
  forecast requests stay relative.
- A change that an application would notice goes in `CHANGELOG.md`, and the README's upgrade notes when it
  breaks something.
