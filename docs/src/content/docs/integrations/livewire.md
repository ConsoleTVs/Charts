---
title: Livewire
description: Use Charts in Livewire 4 components - stable ids, live updates with charts:update, charts that appear in a later response, the injected hook and wire:navigate.
sidebar:
  order: 1
---

Charts works with Livewire 4 (Laravel 12 and 13). It is verified in real Chromium, Firefox and WebKit by the package's
end-to-end tests: `wire:ignore` keeps the DOM morph away from the chart, `wire:navigate` draws the chart again, and
`$this->dispatch()` updates it in place. Livewire is only needed in your application; the package does not require it.

## Rules for a component

1. **Build the chart in `render()` or a method, never in a public property.** Livewire cannot serialize it.
2. **Give it a stable id** with `->id('sales_chart')`. Without it every re-render creates a new random id, a new element
   and a new script. The id must be a JavaScript identifier (letters, digits, `_`, `$`, no leading digit), otherwise an
   `InvalidArgumentException` is thrown. Two charts on a page need different ids.
3. **Render it with `<x-charts::chart>`**, which wraps the chart in `wire:ignore`.

## A component that updates its chart

```php
use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Livewire\Component;

class Sales extends Component
{
    public int $year = 2025;

    public function chart(): Chart
    {
        $chart = (new Chart)->id('sales_chart')->labels(['Jan', 'Feb', 'Mar']);
        $chart->dataset('Users', 'line', Stats::forYear($this->year));

        return $chart;
    }

    public function updatedYear(): void
    {
        // Sends {id, labels, datasets} to the browser. The chart updates in place and keeps its state.
        $this->dispatch('charts:update', ...$this->chart()->updatePayload());
    }

    public function render()
    {
        return view('livewire.sales', ['chart' => $this->chart()]);
    }
}
```

```blade
{{-- resources/views/livewire/sales.blade.php --}}
<div>
    <select wire:model.live="year">
        <option>2024</option>
        <option>2025</option>
    </select>

    <x-charts::chart :chart="$chart" />
</div>
```

The script of every chart listens for the `charts:update` event on `window`; when `event.detail.id` is its id it calls
`<id>_update({labels, datasets})`, which uses the same library specific code as `<id>_refresh()`. `$this->dispatch()`
emits a browser `CustomEvent` on `window` whose `detail` holds the named parameters, which is exactly what the spread
of `updatePayload()` provides. See [Live updates](/guides/live-updates/).

`updatePayload()` throws a `LogicException` when a dataset holds `rawObject()` JavaScript. Options are not part of the
payload, so callbacks in `options()` work with live updates.

## Charts that appear in a later response

Livewire's DOM morph inserts new elements, but the browser never runs the `<script>` inside them. A chart rendered by an
`@if` that becomes true would stay an empty element. `<x-charts::chart>` solves it: it marks its wrapper with
`data-charts` and, when Livewire is installed, includes `charts::livewire`, a small script that registers a Livewire
`morph.added` hook once per page and re-creates the scripts of every inserted `[data-charts]` wrapper so they run.

The hook must be on the page **before** the chart arrives, also when the page started without any chart. The package does
what Livewire does for its own JavaScript: a `RequestHandled` listener (registered only when Livewire is installed) adds
the hook before `</body>` of every full-page HTML response that contains a Livewire component (`wire:snapshot`).
Livewire's JSON update responses are never touched. You have nothing to do.

### Switching the injection off

Publish the config and set:

```php
// config/charts.php
'livewire' => ['inject' => false],
```

Then include the hook once in your layout, after the Livewire scripts or anywhere in the body, if a chart can be the first
one to arrive late:

```blade
@include('charts::livewire')
```

Including it while the injection is on is harmless: the script registers the hook once and the injector skips a page
that already has it.

Charts you print by hand with `container()` and `script()` are not covered by the hook. Use the component, or wrap them in
`<div wire:ignore data-charts>`. `@script` is not needed.

## `wire:navigate`

After a `wire:navigate` visit the script runs again (it listens for `livewire:navigated`). Going back to a page with the
same stable id draws the chart again, because the script compares the element with the one it drew into. Load the
JavaScript library in the layout, before the chart, so it exists on every visit.

## Good to know

- The `charts:update` listener sits on `window`, so it also receives events dispatched with `dispatch()` from any
  component or from `Livewire.dispatch()`.
- Livewire 4 puts `<!--[if BLOCK]><![endif]-->` morph markers around `@if` and `@foreach` of views rendered in a
  component. The package views declare themselves script content so the markers never land in the JavaScript; keep that
  in mind only if you [publish and edit the views](/upgrading/6x-to-8/#published-views).
