# Charts Components

The Blade component of the package.

## Layout

| File | Role |
| --- | --- |
| `Chart.php` | `<x-charts::chart :chart="$chart" />`: renders `charts::components.chart` (a `<div wire:ignore>` wrapper holding `container()` and `script()`). |

## Core concepts

- The service provider registers the folder with `Blade::componentNamespace('ConsoleTVs\\Charts\\Components', 'charts')`,
  which is the registration API for class components of packages on Laravel 11-13. `<x-charts::chart>` therefore needs no
  setup in the app.
- The component only wraps the existing rendering: `container()` and `script()` are untouched and can still be printed
  by hand.
- `wire:ignore` is always present. Without Livewire it is an unknown attribute browsers ignore; with Livewire it keeps the
  DOM morph away from the chart element.

## Typical usage

```blade
<x-charts::chart :chart="$chart" class="rounded border p-4" style="max-width: 40rem" />
```

## Caveats

- Every extra attribute goes to the wrapper `<div>`, not to the chart element.
- A chart first inserted by a Livewire morph does not run its `<script>`; render it on the first load (see UPGRADE.md).
- The chart object must not be a public Livewire property; build it in `render()` and give it a stable `id()`.
