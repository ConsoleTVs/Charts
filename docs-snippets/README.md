# Inertia snippets (React, Vue, Svelte)

Copy-paste material for the documentation site. Nothing here is published as a package: copy `render-chart.mjs` into
your front end and the framework component you need next to it. Verified against Inertia 3 (`inertiajs/inertia-laravel`
3.x, `@inertiajs/*` 3.x with React 19, Vue 3 and Svelte 5) and the real Chart.js 4 and ECharts 6
(`tests/js/render-chart.js`, run by `tests/Feature/InertiaPayloadTest.php`).

## Server side

A chart is `Arrayable` and `JsonSerializable`, so it can be an Inertia prop as it is. Give it a stable id so the
element and its JavaScript globals survive visits:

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

`datasets` and `options` are exactly what the Blade script gives the library, so everything the fluent helpers
(`title()`, `color()`, `displayLegend()`, ...) set is there. Raw JavaScript (`rawObject()` callbacks) cannot travel as
JSON: `toArray()` throws a `LogicException` naming the option path. Leave callbacks out of the PHP chart and set them in
the component instead (see the `options` argument below). An empty `options` arrives as `[]`; `render-chart.mjs`
treats it as `{}`.

## renderChart

`render-chart.mjs` exports `renderChart(element, chart, libraries)`. It returns `{ update(chart), destroy() }`. It
renders `chartjs` (into a `<canvas>`) and `echarts` (into a sized `<div>`). The libraries are passed in, so you choose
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
`renderChart(el, { ...chart, options: { ...chart.options, onClick } }, { Chart })`.

### React 19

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

### Vue 3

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

### Svelte 5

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

The Svelte component re-creates the chart when the prop changes, which is the simplest correct behavior; call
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
