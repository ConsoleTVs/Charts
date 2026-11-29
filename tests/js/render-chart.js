// Runs docs-snippets/render-chart.mjs against the REAL Chart.js and ECharts in jsdom, with `toArray()` JSON
// produced by PHP (see tests/Feature/InertiaPayloadTest.php).
//
// Usage: node render-chart.js <chartjs|echarts> <chart.json> <updated-chart.json>
// <chart.json> is `json_encode($chart)`; it is drawn first, then <updated-chart.json> is passed to update().
// Exits 0 when the library holds the labels, datasets and options of each payload.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');
const { plain, vendor, mockCanvas, mockLayout } = require('./env');

const [library, chartFile, updatedFile] = process.argv.slice(2);
const read = (file) => JSON.parse(fs.readFileSync(file, 'utf8'));

(async () => {
    const chart = read(chartFile);
    const updated = read(updatedFile);
    assert.equal(chart.library, library);

    const element = library === 'chartjs'
        ? '<canvas id="chart" width="400" height="300"></canvas>'
        : '<div id="chart" style="width:400px;height:300px"></div>';
    const { window } = new JSDOM(`<!doctype html><html><body>${element}</body></html>`, { runScripts: 'outside-only', pretendToBeVisual: true });
    mockCanvas(window);
    mockLayout(window);
    const problems = [];
    window.console.error = (...args) => problems.push(args.join(' '));
    window.console.warn = (...args) => problems.push(args.join(' '));
    window.ResizeObserver = class { observe() {} unobserve() {} disconnect() {} };
    window.eval(vendor(library === 'chartjs' ? 'chart.js/dist/chart.umd.min.js' : 'echarts/dist/echarts.js'));

    // The snippet is evaluated inside the jsdom realm: ECharts tells arrays apart with `instanceof Array`, which
    // fails for an array created by this (Node) realm. `export` is dropped, the file is a module only for apps.
    const source = fs.readFileSync(path.join(__dirname, '..', '..', 'docs-snippets', 'render-chart.mjs'), 'utf8');
    const renderChart = window.eval(`${source.replace(/^export /gm, '')}\nrenderChart`);

    const handle = renderChart(window.document.getElementById('chart'), chart, { Chart: window.Chart, echarts: window.echarts });
    if (library === 'chartjs') {
        const instance = window.Chart.getChart(window.document.getElementById('chart'));
        assert.equal(instance.config.type, chart.type);
        assert.deepEqual(plain(instance.data.labels), chart.labels);
        assert.equal(instance.data.datasets.length, chart.datasets.length);
        assert.equal(instance.options.maintainAspectRatio, false);
        handle.update(updated);
        assert.deepEqual(plain(instance.data.labels), updated.labels);
        assert.equal(instance.data.datasets.length, updated.datasets.length);
        assert.deepEqual(plain(instance.data.datasets[0].data), updated.datasets[0].data);
    } else {
        const instance = window.echarts.getInstanceByDom(window.document.getElementById('chart'));
        let option = instance.getOption();
        assert.deepEqual(plain(option.xAxis[0].data), chart.labels);
        assert.equal(option.series.length, chart.datasets.length);
        handle.update(updated);
        option = instance.getOption();
        assert.deepEqual(plain(option.xAxis[0].data), updated.labels);
        assert.equal(option.series.length, updated.datasets.length);
        assert.deepEqual(plain(option.series[0].data), updated.datasets[0].data);
    }
    handle.destroy();
    assert.throws(() => renderChart(null, { library: 'unknown' }, {}), /no renderer for "unknown"/);
    assert.deepEqual(problems, [], 'the library reported problems');
    window.close();
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
