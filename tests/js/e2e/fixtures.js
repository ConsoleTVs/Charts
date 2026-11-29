// Shared helpers of the Playwright specs: the `test` object that fails on any browser console error or page
// exception, the list of libraries, and functions that read a chart's real state in the page.
const base = require('@playwright/test');

const { expect } = base;

/** The `make:chart` keys of the eight libraries; every scenario runs for each of them. */
const LIBRARIES = ['apexcharts', 'billboard', 'chartjs', 'echarts', 'frappe', 'fusioncharts', 'highcharts', 'lightweightcharts'];

/** Labels of the first (`1`) and second (`2`) data set of workbench/app/Support/Demo.php. */
const LABELS = {
    1: ['2025-01-01', '2025-01-02', '2025-01-03'],
    2: ['2025-02-01', '2025-02-02', '2025-02-03', '2025-02-04'],
};

/**
 * `test` with an automatic `errors` fixture: every `console.error` and uncaught page exception is collected and
 * the test fails at the end if there was any (a 404 of a library file shows up as one, too).
 */
const test = base.test.extend({
    errors: [async ({ page }, use) => {
        const errors = [];
        page.on('pageerror', (error) => errors.push(`pageerror: ${error.message}`));
        page.on('console', (message) => message.type() === 'error' && errors.push(`console: ${message.text()}`));
        await use(errors);
        expect(errors, 'browser console errors').toEqual([]);
    }, { auto: true }],
});

/**
 * Waits until the chart `id` is really drawn: the library instance is on `window` (not the element the browser
 * exposes under the same name), the script flagged it rendered, the spinner is hidden and the library produced
 * its output inside the element. FusionCharts renders asynchronously, hence the polling.
 */
async function expectRendered(page, id) {
    await expect.poll(() => page.evaluate((id) => {
        const element = document.getElementById(id);
        const loader = document.getElementById(`${id}_loader`);
        return !!element && !(window[id] instanceof Element) && !!window[id] && window[`${id}_rendered`] === true
            && !!loader && loader.style.display === 'none'
            && (element.tagName === 'CANVAS' ? element.width > 0 : element.querySelector('canvas, svg') !== null);
    }, id), { message: `chart ${id} is rendered` }).toBe(true);
}

/**
 * Reads the category labels the library itself holds for chart `id` (not what the script was given), as an
 * array of strings. Lightweight Charts has no labels: its labels are the times of the first series.
 */
function readLabels(page, library, id) {
    return page.evaluate(([library, id]) => {
        const chart = window[id];
        switch (library) {
            case 'apexcharts': return chart.w.globals.categoryLabels;
            case 'billboard': return chart.categories();
            case 'chartjs':
            case 'frappe': return chart.data.labels;
            case 'echarts': return chart.getOption().xAxis[0].data;
            case 'fusioncharts': return chart.getChartData('json').categories[0].category.map((item) => item.label);
            case 'highcharts': return chart.xAxis[0].categories;
            case 'lightweightcharts': return window[`${id}_series`][0].data().map((point) => point.time);
            default: throw new Error(`unknown library ${library}`);
        }
    }, [library, id]);
}

/** Polls until the labels held by chart `id` equal `labels`. */
async function expectLabels(page, library, id, labels) {
    await expect.poll(() => readLabels(page, library, id).catch(() => null), { message: `labels of ${id}` }).toEqual(labels);
}

module.exports = { test, expect, LIBRARIES, LABELS, expectRendered, expectLabels, readLabels };
