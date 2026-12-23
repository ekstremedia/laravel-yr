<?php

namespace Ekstremedia\LaravelYr\View\Components;

use Ekstremedia\LaravelYr\Services\YrWeatherService;
use Illuminate\View\Component;

class WeatherCard extends Component
{
    public ?array $weather;

    /** When MET last updated the forecast. */
    public ?string $updatedAt;

    public string $location;

    public YrWeatherService $weatherService;

    public function __construct(
        float $latitude,
        float $longitude,
        string $location = 'Unknown Location'
    ) {
        $this->weatherService = app(YrWeatherService::class);
        $forecast = $this->weatherService->getForecast($latitude, $longitude);
        $this->weather = $forecast['timeseries'][0] ?? null;
        $this->updatedAt = $forecast['updated_at'] ?? null;
        $this->location = $location;
    }

    public function render()
    {
        return view('laravel-yr::components.weather-card');
    }

    public function getTemperature(): ?string
    {
        return $this->weather['temperature'] !== null
            ? round($this->weather['temperature'], 1).'°C'
            : null;
    }

    public function getWindSpeed(): ?string
    {
        return $this->weather['wind_speed'] !== null
            ? round($this->weather['wind_speed'], 1).' m/s'
            : null;
    }

    public function getSymbolUrl(): ?string
    {
        if ($this->weather['symbol_code'] ?? null) {
            return $this->weatherService->getSymbolUrl($this->weather['symbol_code']);
        }

        return null;
    }
}
