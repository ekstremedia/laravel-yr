# Changelog

## 2.0.0 (2026-12-23)

See [Upgrading from 1.x](README.md#upgrading-from-1x).

### Breaking

- PHP 8.3 or newer and Laravel 12 or 13.
- `YR_USER_AGENT` is required. There is no default, and the old placeholder or the README example is refused with `MissingUserAgentException` before anything is sent.
- The API routes and the `/yr` demo page are off by default.
- `YrWeatherService::getSymbolUrl()` returns `null` when there is no icon for a code.
- The sun and moon cards show your application's timezone unless given an `offset`.

### Added

- Guzzle 8 support.

### Fixed

- Weather icons show without publishing them. The package looked for them in the wrong folder and fell back to a MET address that no longer serves icons.
- The moon card draws the phase MET reports. A full moon showed as half lit.
- The forecast card groups and labels its days and hours in your application's timezone.
- Sun and moon data are revalidated with `If-Modified-Since`, as the forecast already was.
- The sun and moon endpoints answer 400 to a malformed `date` or `offset` and do not pass it to MET.
- An empty `altitude` means none, not sea level.
- The forecast card and the demo page need no JavaScript. Alpine.js was loaded from a CDN, which gave applications that already run it (Livewire's, for one) a second copy.
- The weather card's "Updated" is when MET updated the forecast, not the hour it forecasts.
- The weather and forecast cards credit MET Norway, as the data's licence requires.
- A failed sun or moon request no longer writes the coordinates to the log. It is reported as an exception, like the other requests.
