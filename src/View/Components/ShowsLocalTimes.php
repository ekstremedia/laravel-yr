<?php

namespace Ekstremedia\LaravelYr\View\Components;

use Carbon\Carbon;

/**
 * For the sun and moon cards, whose constructor takes an `$offset`: without one, times are shown in
 * the application's timezone. With one, they are shown as MET gave them, in that offset.
 */
trait ShowsLocalTimes
{
    /** MET's time as H:i. */
    public function clock(string $time): string
    {
        $time = Carbon::parse($time);

        if ($this->offset === null) {
            $time->setTimezone(config('app.timezone'));
        }

        return $time->format('H:i');
    }

    /** The offset to ask MET for, which decides what counts as the day. */
    private function metOffset(): int
    {
        return $this->offset ?? (int) floor(now(config('app.timezone'))->getOffset() / 3600);
    }
}
