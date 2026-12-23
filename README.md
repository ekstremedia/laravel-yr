# Laravel Yr Weather

Get weather data from [Yr (MET Norway)](https://api.met.no/) in your Laravel apps. Simple, cached, and ready to use.

## Installation

```bash
composer require ekstremedia/laravel-yr
```

Publish the config:

```bash
php artisan vendor:publish --tag=yr-config
```

Add your details to `.env`:

```env
YR_USER_AGENT="YourApp/1.0 (your.email@example.com)"
```

> **Required.** Use your application's name and a way to reach you: its website or an email address of your own. MET Norway asks every application to identify itself and bans made-up identification, so there is no default. Until `YR_USER_AGENT` is set, or while it holds the example address above, the package throws `MissingUserAgentException`.

## Upgrading from 1.2

- `YR_USER_AGENT` is now required. The old placeholder is refused, also when your `.env` or a published `config/yr.php` still holds it.
- The API routes and the `/yr` demo page are now off unless `YR_API_ROUTES` or `YR_DEMO_ROUTE` is `true`. A `config/yr.php` you published earlier keeps its own defaults (`true`): set the two variables, or publish the file again with `--force`.

## Quick Start

### See it in action

The interactive demo page is off by default. Turn it on in `.env`:

```env
YR_DEMO_ROUTE=true
```

Anyone who can reach it can send requests to MET Norway and Nominatim as your application, so keep it to local development. Then visit:

```
http://yourapp.test/yr
```

The demo page features:
- **Live weather display** for any location
- **Location search** - Search by city name (e.g., "Oslo, Norway")
- **Manual coordinates** - Enter latitude/longitude directly
- **Real-time updates** - Weather components update as you change locations

**Search by location:**
```
http://yourapp.test/yr?location=Tokyo,Japan
```

**Use specific coordinates:**
```
http://yourapp.test/yr?latitude=59.9139&longitude=10.7522&location_name=Oslo
```

The requests below need the [API routes](#using-api-routes), which are off by default.

### Get weather by coordinates

```http
GET /api/weather/current?lat=59.9139&lon=10.7522
```

### Get weather by address

```http
GET /api/weather/current?address=Oslo,Norway
```

### Get forecast

```http
GET /api/weather/forecast?lat=59.9139&lon=10.7522
```

### Get sunrise/sunset data

```http
GET /api/weather/sun?lat=59.9139&lon=10.7522
```

### Get moon phase data

```http
GET /api/weather/moon?lat=59.9139&lon=10.7522
```

## Response Example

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

## Usage

### Using the Weather Helper (Recommended)

The easiest way to use this package is through the `WeatherHelper` service:

```php
use Ekstremedia\LaravelYr\Services\WeatherHelper;

$helper = app(WeatherHelper::class);

// Get current weather by address
$result = $helper->getWeatherByAddress('Oslo, Norway');
// Returns: ['current' => [...], 'location' => [...]]

// Get current weather by coordinates
$result = $helper->getWeatherByCoordinates(59.9139, 10.7522, altitude: 90);

// Get forecast
$forecast = $helper->getForecastByAddress('Bergen, Norway');
$forecast = $helper->getForecastByCoordinates(60.39, 5.32, complete: true);

// Get sun data (sunrise/sunset)
$sun = $helper->getSunByAddress('Oslo, Norway');
$sun = $helper->getSunByCoordinates(59.9139, 10.7522, date: '2025-12-25', offset: 1);

// Get moon data (phase, rise/set)
$moon = $helper->getMoonByAddress('Bergen, Norway');
$moon = $helper->getMoonByCoordinates(60.39, 5.32, date: '2025-12-25', offset: 1);
```

### Using API Routes

The package can register API routes (fully configurable). They are off by default:

```env
YR_API_ROUTES=true
```

```
GET /api/weather/current?lat=59.9139&lon=10.7522
GET /api/weather/current?address=Oslo,Norway
GET /api/weather/forecast?lat=59.9139&lon=10.7522
```

These routes are public and have no rate limit, so anyone who finds them can send requests to MET Norway and Nominatim as your application. To throttle or protect them, leave them off and register the controller in your own routes:

```php
// routes/web.php
use Ekstremedia\LaravelYr\Http\Controllers\WeatherController;

Route::middleware('throttle:60,1')->get('/api/weather/current', [WeatherController::class, 'current']);
```

**Customize the package's API routes** in your `.env`:
```env
# Turn them on
YR_API_ROUTES=true

# Customize route prefix (default: api/weather)
YR_API_ROUTE_PREFIX=weather

# Customize endpoint names
YR_API_CURRENT_ENDPOINT=now
YR_API_FORECAST_ENDPOINT=predictions
YR_API_SUN_ENDPOINT=sunrise
YR_API_MOON_ENDPOINT=moonphase
```

With the above config, routes become:
- `/weather/now` (current weather)
- `/weather/predictions` (forecast)
- `/weather/sunrise` (sun data)
- `/weather/moonphase` (moon data)

### Using Services Directly

```php
use Ekstremedia\LaravelYr\Services\YrWeatherService;

$weather = app(YrWeatherService::class)->getCurrentWeather(59.9139, 10.7522);

return view('weather', ['weather' => $weather]);
```

### In Blade templates

**Current weather:**
```blade
<x-yr-weather-card
    :latitude="59.9139"
    :longitude="10.7522"
    location="Oslo, Norway"
/>
```

**5-Day Forecast:**
```blade
<x-yr-forecast-card
    :latitude="59.9139"
    :longitude="10.7522"
    location="Oslo"
    :days="5"
/>
```

**Sunrise/Sunset:**
```blade
<x-yr-sunrise-card
    :latitude="59.9139"
    :longitude="10.7522"
    location="Oslo, Norway"
    date="2025-12-25"
    :offset="1"
/>
```

**Moon Phase:**
```blade
<x-yr-moon-card
    :latitude="59.9139"
    :longitude="10.7522"
    location="Oslo, Norway"
    date="2025-12-25"
    :offset="1"
/>
```

### In JavaScript

```javascript
const response = await fetch('/api/weather/current?address=Bergen,Norway');
const { data } = await response.json();

console.log(`${data.current.temperature}°C`);
```

## Available Data

### Weather Data

Each weather response includes:

- Temperature (actual and feels-like)
- Wind (speed, direction, gusts)
- Humidity and pressure
- Cloud coverage
- Precipitation
- UV index
- Weather symbol/icon code

### Sun Data

Sunrise/sunset responses include:

- Sunrise and sunset times with azimuth
- Solar noon and solar midnight
- Sun elevation angles
- Daylight duration (hours and minutes)

### Moon Data

Moon phase responses include:

- Moon phase (degrees and name: New Moon, Waxing Crescent, etc.)
- Moon phase emoji visualization
- Moonrise and moonset times with azimuth
- High moon and low moon times with elevation

## Configuration

The config file (`config/yr.php`) has these settings:

```php
return [
    // Required, with no default: your application's name and contact
    'user_agent' => env('YR_USER_AGENT'),

    // Cache duration in seconds
    'cache_ttl' => env('YR_CACHE_TTL', 3600),

    // Demo page at /yr, off by default
    'enable_demo_route' => env('YR_DEMO_ROUTE', false),

    // API routes, off by default
    'enable_api_routes' => env('YR_API_ROUTES', false),

    // Customize API route prefix (default: 'api/weather')
    'api_route_prefix' => env('YR_API_ROUTE_PREFIX', 'api/weather'),

    // Customize endpoint names
    'api_current_endpoint' => env('YR_API_CURRENT_ENDPOINT', 'current'),
    'api_forecast_endpoint' => env('YR_API_FORECAST_ENDPOINT', 'forecast'),
    'api_sun_endpoint' => env('YR_API_SUN_ENDPOINT', 'sun'),
    'api_moon_endpoint' => env('YR_API_MOON_ENDPOINT', 'moon'),
];
```

Weather data is automatically cached to avoid hitting the API too often.

### How caching works

The package intelligently caches all API requests:

- **Weather data**: Cached by coordinates and parameters until the `Expires` time MET Norway sends with each answer (forecasts typically expire within the hour). `cache_ttl` is only the fallback when MET sends no `Expires`. Sun and moon data follow the same rule. A failed request is never cached.
- **Geocoding**: Address lookups are cached for 7 days to minimize requests to the geocoding service.
- **Conditional requests**: Once an answer has expired, the next request sends `If-Modified-Since`; a `304 Not Modified` reuses the cached body and keeps it until the new `Expires`. The last good answer is kept for a day for this.

All GET endpoints (`/api/weather/current` and `/api/weather/forecast`) benefit from this caching layer, ensuring fast responses while respecting API rate limits.

## Customization

Want to change how the weather cards look? Publish the views:

```bash
php artisan vendor:publish --tag=yr-views
```

Then edit `resources/views/vendor/laravel-yr/components/weather-card.blade.php`.

Want to use local weather icons? Publish the symbols:

```bash
php artisan vendor:publish --tag=yr-symbols
```

This copies 83 weather symbol SVGs to `public/vendor/laravel-yr/symbols`.

## Licensing and Attribution

### Weather Data

All weather data is provided by [The Norwegian Meteorological Institute (MET Norway)](https://www.met.no/) and is licensed under:
- [Norwegian Licence for Open Government Data (NLOD) 2.0](https://data.norge.no/nlod/en/2.0)
- [Creative Commons 4.0 BY International (CC BY 4.0)](https://creativecommons.org/licenses/by/4.0/)

When using this package, you must provide appropriate credit to MET Norway as the source of the weather data. The package components automatically include the required attribution.

**Required Attribution:**
"Weather data from The Norwegian Meteorological Institute (MET Norway)"

For more details, see [MET Norway's Licensing and Crediting Policy](https://api.met.no/doc/License).

### Weather Icons

The weather symbol SVG files are licensed under the [MIT License](src/resources/symbols/LICENSE).
Copyright (c) 2015-2017 Yr.no.

### Package Code

This Laravel package code is licensed under the MIT License.

## Credits

- Weather data: [The Norwegian Meteorological Institute (MET Norway)](https://www.met.no/)
- Weather icons: [Yr.no](https://www.yr.no/)
- Package developed for easy integration of Norwegian weather data in Laravel applications

## License

MIT License - See LICENSE file for details

Note: This package's MIT license applies only to the package code itself. Weather data and icons have their own licenses as stated above.
