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
