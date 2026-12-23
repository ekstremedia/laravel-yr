<?php

return [
    /*
    |--------------------------------------------------------------------------
    | User Agent
    |--------------------------------------------------------------------------
    |
    | Sent to MET Norway, and to OpenStreetMap's Nominatim when an address is
    | looked up. Give your application's name and a way to reach you: its
    | website or an email address of your own. MET bans made-up identification,
    | so there is no default, and the package refuses to run without one.
    |
    | Example: "MyWeatherApp/1.0 (your.email@example.com)", with your own name
    | and address. The example itself is refused.
    |
    */
    'user_agent' => env('YR_USER_AGENT'),

    /*
    |--------------------------------------------------------------------------
    | Cache TTL
    |--------------------------------------------------------------------------
    |
    | How long a forecast (and sun/moon data) is cached, in seconds, when MET
    | sends no Expires header. When it does, the answer is kept until that
    | Expires time, and an expired answer is revalidated with If-Modified-Since
    | (a 304 reuses the cached body), as MET's terms of service ask.
    | Default: 3600 seconds (1 hour)
    |
    */
    'cache_ttl' => env('YR_CACHE_TTL', 3600),

    /*
    |--------------------------------------------------------------------------
    | Nowcast Cache TTL
    |--------------------------------------------------------------------------
    |
    | The fallback time-to-live for MET Nowcast 2.0 data in seconds, used by
    | getNowcast() when MET sends no Expires header. Nowcast updates every few
    | minutes, so this is intentionally much shorter than 'cache_ttl' above.
    | Default: 300 seconds (5 minutes)
    |
    */
    'nowcast_cache_ttl' => env('YR_NOWCAST_CACHE_TTL', 300),

    /*
    |--------------------------------------------------------------------------
    | Enable Demo Route
    |--------------------------------------------------------------------------
    |
    | Enable the /yr demo route to see an example weather display.
    | Off by default: the page is public and has no rate limit, so anyone who
    | reaches it can send requests to MET and Nominatim as your application.
    |
    */
    'enable_demo_route' => env('YR_DEMO_ROUTE', false),

    /*
    |--------------------------------------------------------------------------
    | Enable API Routes
    |--------------------------------------------------------------------------
    |
    | Enable the API routes for weather data.
    | Off by default: the routes are public and have no rate limit. To protect
    | them, leave this off and register the controller in your own routes.
    |
    */
    'enable_api_routes' => env('YR_API_ROUTES', false),

    /*
    |--------------------------------------------------------------------------
    | API Route Prefix
    |--------------------------------------------------------------------------
    |
    | The prefix for the API routes. Default is 'api/weather' which creates
    | routes like /api/weather/current and /api/weather/forecast.
    |
    | Example: 'weather' would create /weather/current and /weather/forecast
    | Example: 'api/yr' would create /api/yr/current and /api/yr/forecast
    |
    */
    'api_route_prefix' => env('YR_API_ROUTE_PREFIX', 'api/weather'),

    /*
    |--------------------------------------------------------------------------
    | API Current Weather Endpoint
    |--------------------------------------------------------------------------
    |
    | The endpoint name for current weather data.
    | Default: 'current' (creates /api/weather/current)
    |
    */
    'api_current_endpoint' => env('YR_API_CURRENT_ENDPOINT', 'current'),

    /*
    |--------------------------------------------------------------------------
    | API Forecast Endpoint
    |--------------------------------------------------------------------------
    |
    | The endpoint name for forecast data.
    | Default: 'forecast' (creates /api/weather/forecast)
    |
    */
    'api_forecast_endpoint' => env('YR_API_FORECAST_ENDPOINT', 'forecast'),

    /*
    |--------------------------------------------------------------------------
    | API Sun Endpoint
    |--------------------------------------------------------------------------
    |
    | The endpoint name for sunrise/sunset data.
    | Default: 'sun' (creates /api/weather/sun)
    |
    */
    'api_sun_endpoint' => env('YR_API_SUN_ENDPOINT', 'sun'),

    /*
    |--------------------------------------------------------------------------
    | API Moon Endpoint
    |--------------------------------------------------------------------------
    |
    | The endpoint name for moon phase and rise/set data.
    | Default: 'moon' (creates /api/weather/moon)
    |
    */
    'api_moon_endpoint' => env('YR_API_MOON_ENDPOINT', 'moon'),
];
