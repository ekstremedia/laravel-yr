<?php

namespace Ekstremedia\LaravelYr\View\Components;

use Ekstremedia\LaravelYr\Services\SunService;
use Illuminate\View\Component;

class SunriseCard extends Component
{
    use ShowsLocalTimes;

    public ?array $sunData = null;

    public function __construct(
        public float $latitude,
        public float $longitude,
        public ?string $location = null,
        public ?string $date = null,
        public ?int $offset = null
    ) {
        $sunService = app(SunService::class);
        $this->sunData = $sunService->getSunData($latitude, $longitude, $date, $this->metOffset());
    }

    public function render()
    {
        return view('laravel-yr::components.sunrise-card');
    }
}
