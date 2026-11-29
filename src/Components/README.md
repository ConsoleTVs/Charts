# Charts Components

The Blade component of the package.

## Layout

| File | Role |
| --- | --- |
| `Chart.php` | `<x-charts::chart :chart="$chart" />`: renders `charts::components.chart` (a `<div wire:ignore>` wrapper holding `container()` and `script()`). |

## Core concepts

- The service provider registers the folder with `Blade::componentNamespace('ConsoleTVs\\Charts\\Components', 'charts')`,
  which is the registration API for class components of packages on Laravel 12-13. `<x-charts::chart>` therefore needs no
  setup in the app.
- The component only wraps the existing rendering: `container()` and `script()` are untouched and can still be printed
  by hand.
- `wire:ignore` is always present. Without Livewire it is an unknown attribute browsers ignore; with Livewire it keeps the
  DOM morph away from the chart element. `data-charts` marks the wrapper for `charts::livewire` (included when Livewire is
  installed), which runs the script of a chart that a later Livewire response inserts.

## Typical usage

```blade
<x-charts::chart :chart="$chart" class="rounded border p-4" style="max-width: 40rem" />
```

## Caveats

- Every extra attribute goes to the wrapper `<div>`, not to the chart element.
- A chart inserted by a later Livewire response works when the page already had a chart; when the first chart can arrive
  late, `@include('charts::livewire')` once in the layout (see UPGRADE.md).
- The chart object must not be a public Livewire property; build it in `render()` and give it a stable `id()`.
