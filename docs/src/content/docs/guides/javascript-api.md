---
title: JavaScript API
description: The JavaScript globals every chart script defines (the chart instance, create, update, refresh, load, unpack) and the element ids, which your own code may depend on.
sidebar:
  order: 8
---

Each rendered chart defines a small set of globals, all named after the chart id (`<id>` below; `$chart->id` in PHP).
They are declared with `var`, so they are also properties of `window`, and the names are part of the public contract:
your JavaScript may rely on them.

| Global | What it is |
| --- | --- |
| `window.<id>` | The chart instance of the library (a Chart.js `Chart`, an ECharts instance, ...). Available once the chart is drawn. |
| `<id>_create(data, labels)` | Builds the chart from datasets (and optionally labels). Called by the loader. |
| `<id>_update(payload)` | Updates the drawn chart in place. `payload` is `{labels?, datasets}`. |
| `<id>_refresh(url?)` | API mode only. Fetches `url` (or the last URL) and updates the chart. |
| `<id>_load()` | Creates the chart if it does not exist yet; safe to call again. |
| `<id>_rendered` | `true` once the chart exists. |
| `<id>_api_url` | API mode only. The URL `<id>_refresh()` fetches from. |
| `<id>_unpack(data)` | Normalizes an API payload (datasets, or `{labels, datasets}`) to `{datasets, labels}`. |
| `<id>_element` | The element the chart was last drawn into. |
| `<id>_onupdate` | The listener of the `charts:update` window event. |

Element ids: `<id>` is the canvas or `div` of the chart, `<id>_loader` the loading spinner.

## When the script runs

The script runs `<id>_load` immediately when the document is already complete (scripts injected later), otherwise on the
window `load` event, and again on `turbolinks:load`, `turbo:load` and `livewire:navigated`. A guard makes it idempotent,
and when an element with the same id was replaced (going back with `wire:navigate` or Turbo to a page with a stable id)
the chart is drawn again into the new element.

## Stable ids

By default the id is 25 random lowercase letters, new for every object. Set your own when something outside the
rendered page must refer to the chart:

```php
$chart->id('sales_chart');
```

```js
window.sales_chart.data.datasets[0].hidden = true;
window.sales_chart.update();
```

## Update from your own code

```js
sales_chart_update({ labels: ['Q1', 'Q2'], datasets: [{ label: 'Users', data: [3, 4] }] });
// or, equivalent, as an event any listener can send:
window.dispatchEvent(new CustomEvent('charts:update', { detail: { id: 'sales_chart', labels: [...], datasets: [...] } }));
```

`datasets` must be in the library's format: take them from `$chart->updatePayload()` or `$chart->apiWithLabels()` rather
than writing them by hand. See [Live updates](/guides/live-updates/).
