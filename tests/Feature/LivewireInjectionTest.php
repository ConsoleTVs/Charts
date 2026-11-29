<?php

use ConsoleTVs\Charts\ChartsServiceProvider;
use Illuminate\Events\Dispatcher;
use Illuminate\Foundation\Http\Events\RequestHandled;
use Illuminate\Support\Facades\Route;

// Covers the automatic injection of the charts::livewire hook (Support\LivewireHookInjector, registered by the
// provider): a full-page HTML response with a Livewire component gets the script once before </body>; JSON,
// pages without Livewire and pages that already have it stay as they are; charts.livewire.inject turns it off.

/** Registers a route that returns the given body and returns the content of its response. */
function respondWith(string $body, string $type = 'text/html'): string
{
    Route::get('/hook-page', fn () => response($body, 200, ['Content-Type' => $type]));

    return test()->get('/hook-page')->getContent();
}

it('injects the hook once before the body end of a page with a Livewire component', function () {
    $html = respondWith('<html><body><div wire:snapshot="{}"></div></body></html>');

    expect(substr_count($html, 'window.chartsLivewire = true'))->toBe(1)
        ->and(strpos($html, 'window.chartsLivewire'))->toBeLessThan(strpos($html, '</body>'));
});

it('leaves pages alone that already have the hook, have no Livewire component, or are not HTML', function () {
    $manual = '<html><body><div wire:snapshot="{}"></div><script>window.chartsLivewire = true;</script></body></html>';

    expect(respondWith($manual))->toBe($manual)
        ->and(respondWith('<html><body>plain</body></html>'))->not->toContain('chartsLivewire')
        ->and(respondWith('{"a":"wire:snapshot"}', 'application/json'))->not->toContain('chartsLivewire');
});

it('registers the listener only when charts.livewire.inject is not false', function () {
    $listens = function (bool $inject): bool {
        config(['charts.livewire.inject' => $inject]);
        $this->app->instance('events', $events = new Dispatcher($this->app));
        (new ChartsServiceProvider($this->app))->boot();

        return $events->hasListeners(RequestHandled::class);
    };

    expect($listens(false))->toBeFalse()
        ->and($listens(true))->toBeTrue();
});
