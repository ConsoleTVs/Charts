<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Support;

use Illuminate\Foundation\Http\Events\RequestHandled;

/**
 * Adds the `charts::livewire` hook script to full-page HTML responses that
 * contain Livewire components, the same way Livewire injects its own assets.
 *
 * Why it exists: a Livewire morph never runs the `<script>` of an element it
 * inserts, so the hook of `charts::livewire` (which runs those scripts) must be
 * on the page BEFORE the first chart arrives. `<x-charts::chart>` includes it
 * itself, which is too late when the page starts without a chart. Livewire 4
 * solves the same problem for its own JavaScript with a listener on the
 * `RequestHandled` event (`SupportAutoInjectedAssets`); this class is that
 * technique for the hook, so apps do not have to add `@include('charts::livewire')`
 * to their layout.
 *
 * The provider registers it only when Livewire is installed and
 * `charts.livewire.inject` is not `false`. It acts on a response only when it
 * is a successful (200) `text/html` response, contains a Livewire component
 * (its `wire:snapshot` attribute) and a closing `</body>` tag, and does not
 * already carry the hook (a manual include or a chart component printed it;
 * the script is guarded and would be harmless twice, but is not repeated).
 * Livewire's own update requests return JSON and are never touched. The response
 * `original` data is preserved, as Livewire does, so `$response->original` and
 * test assertions on the view data keep working.
 *
 * Example:
 *
 *     // ChartsServiceProvider::boot() does this when Livewire is installed:
 *     $this->app['events']->listen(RequestHandled::class, new LivewireHookInjector);
 *
 * @see \ConsoleTVs\Charts\ChartsServiceProvider
 */
final class LivewireHookInjector
{
    /**
     * Injects the hook script before the last `</body>` of the response, when
     * the response qualifies (see the class description).
     *
     * Nothing is changed for non HTML responses, redirects, error pages, pages
     * without Livewire components, pages that already contain
     * `window.chartsLivewire`, or HTML without a `</body>`.
     *
     * Example:
     *
     *     (new LivewireHookInjector)(new RequestHandled($request, $response));
     *
     * @param RequestHandled $handled The event Laravel fires after the kernel handled a request; its response is modified in place.
     */
    public function __invoke(RequestHandled $handled): void
    {
        $response = $handled->response;

        if (!str_contains((string) $response->headers->get('content-type'), 'text/html') || $response->getStatusCode() !== 200) {
            return;
        }

        $html = (string) $response->getContent();
        $end = strripos($html, '</body>');

        if ($end === false || !str_contains($html, 'wire:snapshot') || str_contains($html, 'window.chartsLivewire')) {
            return;
        }

        $original = $response->original ?? null;
        $response->setContent(substr($html, 0, $end).view('charts::livewire')->render()."\n".substr($html, $end));
        $response->original = $original;
    }
}
