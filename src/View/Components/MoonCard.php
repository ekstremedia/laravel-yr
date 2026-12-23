<?php

namespace Ekstremedia\LaravelYr\View\Components;

use Ekstremedia\LaravelYr\Services\MoonService;
use Illuminate\View\Component;

class MoonCard extends Component
{
    use ShowsLocalTimes;

    public ?array $moonData = null;

    public function __construct(
        public float $latitude,
        public float $longitude,
        public ?string $location = null,
        public ?string $date = null,
        public ?int $offset = null
    ) {
        $moonService = app(MoonService::class);
        $this->moonData = $moonService->getMoonData($latitude, $longitude, $date, $this->metOffset());
    }

    public function render()
    {
        return view('laravel-yr::components.moon-card');
    }

    /**
     * The lit part of the moon as an SVG path on a circle of radius 1. MET gives the phase in
     * degrees (0 new, 90 first quarter, 180 full, 270 last quarter). The outline is half the
     * circle on the lit side, closed by the terminator: half an ellipse |cos(phase)| wide. Seen
     * from north of the equator a waxing moon is lit on the right, from south of it on the left.
     */
    public function litPath(): string
    {
        $phase = fmod($this->moonData['moon_phase'] ?? 0, 360);
        $bulge = round(cos(deg2rad($phase)), 3);
        $waxing = $phase < 180;
        $litOnTheRight = $waxing === ($this->latitude >= 0);

        // A crescent's terminator curves towards the lit side, a gibbous moon's away from it.
        $outline = $litOnTheRight ? 1 : 0;
        $terminator = $bulge > 0 ? 1 - $outline : $outline;

        return sprintf('M 0 -1 A 1 1 0 0 %d 0 1 A %s 1 0 0 %d 0 -1', $outline, abs($bulge), $terminator);
    }
}
