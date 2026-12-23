<?php

use Ekstremedia\LaravelYr\Services\YrWeatherService;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

it('inlines the bundled icon when none is published', function () {
    $url = app(YrWeatherService::class)->getSymbolUrl('partlycloudy_night');

    expect($url)->toStartWith('data:image/svg+xml;base64,')
        ->and(base64_decode(Str::after($url, 'base64,')))
        ->toBe(file_get_contents(__DIR__.'/../../src/resources/symbols/partlycloudy_night.svg'));
});

it('has an icon for every symbol it bundles', function () {
    $service = app(YrWeatherService::class);
    $files = File::glob(__DIR__.'/../../src/resources/symbols/*.svg');

    expect($files)->toHaveCount(83);

    foreach ($files as $file) {
        expect($service->getSymbolUrl(basename($file, '.svg')))->toStartWith('data:image/svg+xml;base64,');
    }
});

it('links to the published icon when there is one', function () {
    $published = public_path('vendor/laravel-yr/symbols/clearsky_day.svg');
    File::ensureDirectoryExists(dirname($published));
    File::put($published, '<svg xmlns="http://www.w3.org/2000/svg"/>');

    try {
        expect(app(YrWeatherService::class)->getSymbolUrl('clearsky_day'))
            ->toEndWith('/vendor/laravel-yr/symbols/clearsky_day.svg');
    } finally {
        File::delete($published);
    }
});

it('has no URL for something it has no icon for', function (string $code) {
    expect(app(YrWeatherService::class)->getSymbolUrl($code))->toBeNull();
})->with([
    'an unknown code' => ['sharknado_day'],
    'a path' => ['../../../../composer'],
    'nothing' => [''],
]);
