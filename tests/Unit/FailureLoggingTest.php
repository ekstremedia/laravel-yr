<?php

use Ekstremedia\LaravelYr\Services\MoonService;
use Ekstremedia\LaravelYr\Services\SunService;
use Illuminate\Log\Events\MessageLogged;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Http;

// An application can redact what is reported to its exception handler, but not a line the package writes itself.
it('writes no coordinates to the log when a request fails', function (string $service, string $method) {
    $logged = [];
    Event::listen(function (MessageLogged $event) use (&$logged) {
        $logged[] = $event->message.json_encode(Arr::except($event->context, 'exception'));
    });
    Http::fake(['*' => Http::response('Service Unavailable', 503)]);

    expect((new $service)->$method(59.9139, 10.7522))->toBeNull()
        ->and($logged)->toHaveCount(1)
        ->and($logged[0])->toContain('503')->not->toContain('59.9139')->not->toContain('10.7522');
})->with([
    'sun' => [SunService::class, 'getSunData'],
    'moon' => [MoonService::class, 'getMoonData'],
]);
