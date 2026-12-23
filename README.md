# Laravel Yr Weather

Get weather data from [Yr (MET Norway)](https://api.met.no/) in your Laravel apps. Simple, cached, and ready to use.

Requires PHP 8.3 or newer and Laravel 12 or 13. Coming from 1.x? See [Upgrading](#upgrading-from-1x).

## Installation

```bash
composer require ekstremedia/laravel-yr
```

Add your details to `.env`:

```env
YR_USER_AGENT="YourApp/1.0 (your.email@example.com)"
```

> **Required.** Use your application's name and a way to reach you: its website or an email address of your own. MET Norway asks every application to identify itself and bans made-up identification, so there is no default. While `YR_USER_AGENT` is unset, or holds the example address above, anything that would send a request throws `MissingUserAgentException`.

Publish the weather icons (recommended). Pages then link to the files; without them, each icon is written into the page:

```bash
php artisan vendor:publish --tag=yr-symbols
```

The configuration can be published too, with `--tag=yr-config`.

## Usage

### In PHP

`WeatherHelper` takes coordinates or an address:

```php
use Ekstremedia\LaravelYr\Services\WeatherHelper;

$helper = app(WeatherHelper::class);

// Current weather: ['current' => [...], 'location' => [...]]
$helper->getWeatherByAddress('Oslo, Norway');
$helper->getWeatherByCoordinates(59.9139, 10.7522, altitude: 90);

// Forecast: ['forecast' => [...], 'location' => [...]]
$helper->getForecastByAddress('Bergen, Norway');
$helper->getForecastByCoordinates(60.39, 5.32, complete: true);

// Sunrise and sunset, moon phase and rise/set
$helper->getSunByCoordinates(59.9139, 10.7522, date: '2025-12-25', offset: 1);
$helper->getMoonByAddress('Bergen, Norway');
```

Each returns `null` when MET or the address lookup cannot answer.

The services can be used directly too. MET's Nowcast (precipitation for the next couple of hours, Nordic countries only) is on `YrWeatherService`:

```php
use Ekstremedia\LaravelYr\Services\YrWeatherService;

$weather = app(YrWeatherService::class)->getCurrentWeather(59.9139, 10.7522);
$nowcast = app(YrWeatherService::class)->getNowcast(59.9139, 10.7522);
```

### In Blade

```blade
<x-yr-weather-card :latitude="59.9139" :longitude="10.7522" location="Oslo" />

<x-yr-forecast-card :latitude="59.9139" :longitude="10.7522" location="Oslo" :days="5" />

<x-yr-sunrise-card :latitude="59.9139" :longitude="10.7522" location="Oslo" date="2025-12-25" />

<x-yr-moon-card :latitude="59.9139" :longitude="10.7522" location="Oslo" />
```

The cards need no JavaScript and load nothing from other hosts. They show times in your application's timezone (`config('app.timezone')`). Give the sun or moon card an `offset` (whole hours from UTC) to show MET's times in that offset instead.

### API routes

Off by default. Turn them on in `.env`:

```env
YR_API_ROUTES=true
```

```
GET /api/weather/current?lat=59.9139&lon=10.7522
GET /api/weather/current?address=Oslo,Norway
GET /api/weather/forecast?lat=59.9139&lon=10.7522&altitude=90
GET /api/weather/sun?lat=59.9139&lon=10.7522&date=2025-12-25&offset=1
GET /api/weather/moon?lat=59.9139&lon=10.7522
```

```json
{
  "success": true,
  "data": {
    "current": {
      "temperature": 8.5,
      "feels_like": 6.2,
      "wind_speed": 3.2,
      "humidity": 65,
      "precipitation_amount": 0.0
    },
    "location": {
      "latitude": 59.9139,
      "longitude": 10.7522,
      "name": "Oslo, Norway"
    }
  }
}
```

These routes are public and have no rate limit, so anyone who finds them can send requests to MET Norway and Nominatim as your application. To throttle or protect them, leave them off and register the controller in your own routes:

```php
// routes/web.php
use Ekstremedia\LaravelYr\Http\Controllers\WeatherController;

Route::middleware('throttle:60,1')->get('/api/weather/current', [WeatherController::class, 'current']);
```

The package's own routes can be renamed:

```env
YR_API_ROUTE_PREFIX=weather        # default: api/weather
YR_API_CURRENT_ENDPOINT=now        # default: current
YR_API_FORECAST_ENDPOINT=predictions
YR_API_SUN_ENDPOINT=sunrise
YR_API_MOON_ENDPOINT=moonphase
```

### Demo page

A page at `/yr` that shows all four cards, with a search by place or coordinates. Off by default:

```env
YR_DEMO_ROUTE=true
```

Anyone who can reach it can send requests to MET Norway and Nominatim as your application, so keep it to local development.

## Available data

- **Weather:** temperature (actual and feels-like), wind (speed, direction, gusts), humidity, pressure, cloud coverage, precipitation, UV index (complete forecast), symbol code.
- **Sun:** sunrise and sunset with azimuth, solar noon and midnight with elevation, daylight duration.
- **Moon:** phase (degrees, name and emoji), moonrise and moonset with azimuth, high and low moon.

## Configuration

`config/yr.php`:

| Key | Environment | Default |
| --- | --- | --- |
| `user_agent` | `YR_USER_AGENT` | none, required |
| `cache_ttl` | `YR_CACHE_TTL` | `3600` |
| `nowcast_cache_ttl` | `YR_NOWCAST_CACHE_TTL` | `300` |
| `enable_api_routes` | `YR_API_ROUTES` | `false` |
| `enable_demo_route` | `YR_DEMO_ROUTE` | `false` |
| `api_route_prefix` | `YR_API_ROUTE_PREFIX` | `api/weather` |

The endpoint names are `api_current_endpoint`, `api_forecast_endpoint`, `api_sun_endpoint` and `api_moon_endpoint`.

To change how the cards look, publish the views and edit them in `resources/views/vendor/laravel-yr`:

```bash
php artisan vendor:publish --tag=yr-views
```

## Caching

The package asks MET as its terms of service require:

- An answer is cached until the `Expires` time MET sends with it. `cache_ttl` (or `nowcast_cache_ttl`) applies only when MET sends none.
- After that, the next request sends `If-Modified-Since`, and a `304 Not Modified` reuses the cached answer. The last good answer is kept for a day for this.
- A failed request is never cached.
- Address lookups are cached for 7 days.

## Upgrading from 1.x

- **PHP 8.3+ and Laravel 12 or 13.** Laravel 10 and 11 no longer get security fixes.
- **`YR_USER_AGENT` is required.** The old placeholder is refused, also when your `.env` or a published `config/yr.php` still holds it.
- **The API routes and the demo page are off** unless `YR_API_ROUTES` or `YR_DEMO_ROUTE` is `true`. A `config/yr.php` you published earlier keeps its own defaults (`true`): set the two variables, or publish the file again with `--force`.
- **Published views** keep working but miss the fixes. Delete them, or publish them again and redo your changes.
- **`getSymbolUrl()` returns `null`** for a code the package has no icon for.
- **The sun and moon cards** take `offset` as `null` by default, and then show your application's timezone instead of UTC.

## Development

```bash
composer install
composer test          # Pest; never calls MET or Nominatim
composer format:test   # Pint
```

## Licensing and attribution

### Weather data

All weather data is provided by [The Norwegian Meteorological Institute (MET Norway)](https://www.met.no/) and is licensed under:
- [Norwegian Licence for Open Government Data (NLOD) 2.0](https://data.norge.no/nlod/en/2.0)
- [Creative Commons 4.0 BY International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/)

When using this package, you must credit MET Norway as the source of the weather data: "Weather data from The Norwegian Meteorological Institute (MET Norway)". The sun and moon cards and the demo page include the credit; with the weather and forecast cards, add it yourself.

For more details, see [MET Norway's Licensing and Crediting Policy](https://api.met.no/doc/License).

### Weather icons

The weather symbol SVG files are licensed under the [MIT License](src/resources/symbols/LICENSE). Copyright (c) 2015-2017 Yr.no.

### Package code

MIT License, see [LICENSE](LICENSE). It applies to the package code only; weather data and icons have their own licenses as stated above.
