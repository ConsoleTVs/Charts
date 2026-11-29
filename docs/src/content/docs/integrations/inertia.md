---
title: Inertia
description: Pass a chart as an Inertia prop with toArray() and draw it in React 19, Vue 3 or Svelte 5 with the tested renderChart helper.
sidebar:
  order: 2
---

A chart is `Arrayable` and `JsonSerializable`, so it can be an Inertia 3 prop as it is. The front end gets plain data and
draws it with the JavaScript library you installed from npm. Verified against Inertia 3 with React 19, Vue 3 and
Svelte 5, and the real Chart.js 4 and ECharts 6 (the package tests the helper below against them).

## Server side

Give the chart a stable id so the element and its JavaScript state survive visits:

```php
use ConsoleTVs\Charts\Classes\Chartjs\Chart;
use Inertia\Inertia;

public function index()
{
    $chart = (new Chart)->id('sales')->labels(['Jan', 'Feb', 'Mar']);
    $chart->dataset('Users', 'line', [10, 20, 30])->color('#3490DC');

    return Inertia::render('Dashboard', ['chart' => $chart]);
}
```

## The payload

The prop is `$chart->toArray()`:

```json
{
  "library": "chartjs",
  "type": "line",
  "id": "sales",
  "labels": ["Jan", "Feb", "Mar"],
  "datasets": [{ "label": "Users", "type": "line", "data": [10, 20, 30], "borderColor": "#3490DC" }],
  "options": { "maintainAspectRatio": false, "scales": { "y": { "beginAtZero": true } } },
  "height": 400,
  "width": null,
  "cdn": "https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js"
}
```

| Key | Value |
| --- | --- |
| `library` | Lower case library name: `apexcharts`, `billboard`, `chartjs`, `echarts`, `frappe`, `fusioncharts`, `highcharts`, `lightweightcharts` |
| `type` | The chart type (the first dataset's type when none is set, `''` without datasets) |
| `id` | The chart id (use `id()` for a stable one) |
| `labels` | The labels, in the library's shape (FusionCharts: `[{label}]`) |
| `datasets` | The library formatted datasets, padded to the labels, exactly what `formatDatasets()` prints |
| `options` | The resolved options, including computed ones such as the ECharts `xAxis.data`; `[]` when empty |
| `height`, `width` | As set (`int`, `string` or `null`) |
| `cdn` | A pinned CDN script URL of the library's major |

Not included: the API URL of `load()`, the Chart.js `plugins` and the ECharts `theme`.

:::caution[Raw JavaScript cannot be sent as JSON]
If the options or a dataset contain a `rawObject()` value, `toArray()` (and so `json_encode($chart)`) throws a
`LogicException` naming the path (`options.plugins.tooltip.callbacks.label`). Set callbacks in the front end component
instead, as shown below.
:::

## `renderChart()`

`render-chart.mjs` exports `renderChart(element, chart, libraries)`. It returns `{ update(chart), destroy() }`, renders
`chartjs` (into a `<canvas>`) and `echarts` (into a sized `<div>`), and takes the libraries as an argument so you choose
how they load:

```js
import Chart from 'chart.js/auto';
import * as echarts from 'echarts';
import { renderChart } from './render-chart.mjs';

const handle = renderChart(canvasOrDiv, props.chart, { Chart, echarts });
handle.update(newChartProp);
handle.destroy();
```

To add JavaScript callbacks, mutate the payload before drawing it:

```js
renderChart(el, { ...chart, options: { ...chart.options, onClick } }, { Chart });
```

The helper lives in the repository at
[`docs-snippets/render-chart.mjs`](https://github.com/ConsoleTVs/Charts/blob/main/docs-snippets/render-chart.mjs); copy it into
your front end. Its full source is below and is kept in sync with that file when the docs are built.

<!-- generated:render-chart -->

```js title="render-chart.mjs"
// renderChart(): draws the output of `$chart->toArray()` (an Inertia prop, a JSON API response) with the
// matching JavaScript library. Copy this file into your front end, or only the renderer of the library you use.
//
// It is framework free on purpose: the React, Vue and Svelte snippets in README.md only call it from their
// mount, update and unmount hooks. It is tested against the real Chart.js 4 and ECharts 6 (tests/js/render-chart.js).
//
// The libraries are passed in, so you decide how they are loaded (a bundler import or a script tag global):
//
//     import Chart from 'chart.js/auto';
//     import * as echarts from 'echarts';
//     const handle = renderChart(element, props.chart, { Chart, echarts });
//     handle.update(newProps.chart);   // new labels/datasets/options, same chart
//     handle.destroy();                // on unmount
//
// Only the libraries of the libraries object below are drawn here; for another library follow the same shape:
// create the chart from `chart.labels`, `chart.datasets` and `chart.options`, and implement update and destroy
// with that library's own calls (the Blade scripts in src/Views/<library>/script.blade.php are the reference).

/** Chart.js options may arrive as `[]` (an empty PHP array); the library wants an object. */
const asObject = (value) => (Array.isArray(value) ? {} : value);

/**
 * One entry per library, keyed like `toArray()['library']`. Each creates the chart in `element` and returns
 * `{ update(chart), destroy() }`.
 */
export const renderers = {
    /** `element` must be a `<canvas>`. Needs `{ Chart }` (Chart.js 4). */
    chartjs(element, chart, { Chart }) {
        const config = (next) => ({
            type: next.type || next.datasets[0]?.type,
            data: { labels: next.labels, datasets: next.datasets },
            options: asObject(next.options),
        });
        const instance = new Chart(element, config(chart));
        return {
            update(next) {
                const { data, options } = config(next);
                instance.data.labels = data.labels;
                instance.data.datasets = data.datasets;
                instance.options = options;
                instance.update();
            },
            destroy: () => instance.destroy(),
        };
    },

    /** `element` must be a sized `<div>`. Needs `{ echarts }` (ECharts 6). */
    echarts(element, chart, { echarts }) {
        const instance = echarts.init(element);
        // `options` already holds the resolved xAxis.data (the labels); the datasets are the series.
        const option = (next) => ({ ...asObject(next.options), series: next.datasets });
        instance.setOption(option(chart));
        return {
            // replaceMerge drops series that are gone, like the PHP package's own refresh does.
            update: (next) => instance.setOption(option(next), { replaceMerge: ['series'] }),
            destroy: () => instance.dispose(),
        };
    },
};

/**
 * Draws a `toArray()` payload into an element.
 *
 * @param {HTMLElement} element The `<canvas>` (Chart.js) or sized `<div>` (ECharts) to draw into.
 * @param {object} chart The `toArray()` output: `library`, `type`, `labels`, `datasets`, `options`, ...
 * @param {object} libraries The loaded libraries by name, for example `{ Chart, echarts }`.
 * @returns {{ update(chart: object): void, destroy(): void }} Call `update` with a new payload, `destroy` on unmount.
 * @throws {Error} When no renderer exists for `chart.library`.
 */
export function renderChart(element, chart, libraries) {
    const renderer = renderers[chart.library];
    if (!renderer) {
        throw new Error(`renderChart() has no renderer for "${chart.library}"; add one next to chartjs and echarts.`);
    }
    return renderer(element, chart, libraries);
}
```

<!-- /generated:render-chart -->

## React 19

```jsx
import { useEffect, useRef } from 'react';
import Chart from 'chart.js/auto';
import * as echarts from 'echarts';
import { renderChart } from './render-chart.mjs';

export default function ChartView({ chart, className }) {
    const element = useRef(null);
    const handle = useRef(null);

    // Create once per element, destroy on unmount.
    useEffect(() => {
        handle.current = renderChart(element.current, chart, { Chart, echarts });
        return () => handle.current.destroy();
    }, [chart.library, chart.id]);

    // New props (a partial reload, router.reload({ only: ['chart'] })) update the chart in place.
    useEffect(() => handle.current?.update(chart), [chart]);

    const Tag = chart.library === 'chartjs' ? 'canvas' : 'div';
    return (
        <div className={className}>
            <Tag ref={element} style={{ height: chart.height ?? undefined, width: chart.width ?? undefined }} />
        </div>
    );
}
```

## Vue 3

```vue
<script setup>
import { onMounted, onBeforeUnmount, ref, watch } from 'vue';
import Chart from 'chart.js/auto';
import * as echarts from 'echarts';
import { renderChart } from './render-chart.mjs';

const props = defineProps({ chart: { type: Object, required: true } });
const element = ref(null);
let handle = null;

onMounted(() => { handle = renderChart(element.value, props.chart, { Chart, echarts }); });
onBeforeUnmount(() => handle?.destroy());
watch(() => props.chart, (chart) => handle?.update(chart), { deep: true });
</script>

<template>
    <div>
        <canvas v-if="chart.library === 'chartjs'" ref="element" :style="{ height: chart.height + 'px' }" />
        <div v-else ref="element" :style="{ height: chart.height + 'px' }" />
    </div>
</template>
```

## Svelte 5

```svelte
<script>
    import Chart from 'chart.js/auto';
    import * as echarts from 'echarts';
    import { renderChart } from './render-chart.mjs';

    let { chart } = $props();
    let element = $state(null);
    let handle = null;

    // Runs when the element exists, again for another chart id; cleans up before each run and on destroy.
    $effect(() => {
        if (!element) return;
        handle = renderChart(element, chart, { Chart, echarts });
        return () => handle.destroy();
    });
</script>

{#if chart.library === 'chartjs'}
    <canvas bind:this={element} style:height="{chart.height}px"></canvas>
{:else}
    <div bind:this={element} style:height="{chart.height}px"></div>
{/if}
```

The Svelte component re-creates the chart when the prop changes, which is the simplest correct behavior. Call
`handle.update(chart)` from a separate `$effect` if you want in-place updates like the React and Vue versions.

## Other libraries

The pattern is the same for every library: create it from `chart.labels`, `chart.datasets` and `chart.options`, and
implement `update` and `destroy` with that library's calls. The Blade scripts in `src/Views/<library>/script.blade.php`
are the reference for how each library maps the payload (the `<id>_create` and `<id>_update` functions).

| `library` | Create | Update | Destroy |
| --- | --- | --- | --- |
| `chartjs` | `new Chart(canvas, { type, data: { labels, datasets }, options })` | set `data.labels`, `data.datasets`, `update()` | `destroy()` |
| `echarts` | `echarts.init(div)`, `setOption({ ...options, series: datasets })` | `setOption(..., { replaceMerge: ['series'] })` | `dispose()` |
| `highcharts` | `Highcharts.chart(div, { ...options, series: datasets })` (labels are in `options.xAxis.categories`) | `chart.update({ series: datasets }, true, true)` | `destroy()` |
| `apexcharts`, `billboard`, `frappe`, `fusioncharts`, `lightweightcharts` | see the matching script view for the exact mapping of labels and datasets | the `<id>_update(payload)` function | the library's `destroy()` |
