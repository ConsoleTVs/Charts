---
title: Live updates
description: Update a rendered chart in place with the charts:update event and updatePayload(), from Livewire, plain JavaScript or the update function the script defines.
sidebar:
  order: 7
---

A chart that is already on the page can receive new labels and datasets without being drawn again, keeping its state
(hidden series, zoom, animation). There are three ways to trigger it; all end in the same library specific update code.

| Trigger | Use it when |
| --- | --- |
| `<id>_refresh(url?)` | The data comes from an endpoint ([Loading data](/guides/loading-data/)). |
| The `charts:update` event | The server or your JavaScript already has the data: Livewire, websockets, Echo. |
| `<id>_update(payload)` | You call the chart's update function directly from your own JavaScript. |

## The payload

```php
$chart->id('sales_chart')->labels(['Jan', 'Feb'])->dataset('Users', 'line', [1, 2]);

$chart->updatePayload();
// ['id' => 'sales_chart', 'labels' => ['Jan', 'Feb'], 'datasets' => [['label' => 'Users', 'data' => [1, 2], ...]]]
```

`updatePayload()` returns `{id, labels, datasets}` in the library's own dataset format, padded to the labels, exactly what
`apiWithLabels()` sends. `labels` is optional when you send your own payload. Options are **not** part of it. It throws a
`LogicException` when a dataset contains [raw JavaScript](/guides/raw-callbacks/), because code cannot travel in an
event.

## Stable ids

The event addresses the chart by id, so give it one that survives re-renders:

```php
$chart = (new \ConsoleTVs\Charts\Classes\Chartjs\Chart)->id('sales_chart');
```

The id must be a valid JavaScript identifier (letters, digits, `_` and `$`, not starting with a digit), otherwise an
`InvalidArgumentException` is thrown. Two charts on a page need different ids.

## From Livewire

```php
$this->dispatch('charts:update', ...$chart->updatePayload());
```

See [Livewire](/integrations/livewire/) for a full component.

## From plain JavaScript

```js
window.dispatchEvent(new CustomEvent('charts:update', {
  detail: { id: 'sales_chart', labels: ['Jan', 'Feb'], datasets: [/* library format */] },
}));
```

The listener sits on `window`. A chart updates when `detail.id` is its id and it is already drawn; other charts ignore
the event. The payload can come from anywhere, for example a JSON endpoint that returns `$chart->updatePayload()`;
you can also call `<id>_update(payload)` yourself.

## What happens per library

Every library defines its own update: Chart.js replaces `data.labels` and `data.datasets` and calls `update()`; ECharts
merges with `replaceMerge: ['series']`; Highcharts calls `update({series}, true, true)`. In these three, series that are
not in the new payload are removed. The exact code is in `src/Views/<library>/script.blade.php`; the globals are listed in
[JavaScript API](/guides/javascript-api/).
