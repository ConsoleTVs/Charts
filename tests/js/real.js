// Runs a rendered chart script against the REAL JavaScript library (not a stub)
// inside jsdom and asserts on the chart the library built from it.
//
// Usage: node real.js <library> <script-file> [scenario] [payloads-file]
//   library   chartjs | echarts | frappe | fusioncharts | highcharts | billboard | apexcharts | lightweightcharts
//   script    file holding the body of the rendered <script> (see
//             tests/Feature/RealLibraryTest.php, which produces it)
//   scenario  name of the PHP chart configuration the script was rendered from;
//             selects the assertions in `scenarios` below. Default: "default".
//   payloads  optional JSON file with two API payloads ({labels, datasets}). The
//             script is then an API mode script: the stubbed fetch() answers the
//             first request with payloads[0] (initial load) and the next with
//             payloads[1] (`<id>_refresh()`), and `refreshed` assertions run last.
//
// Exits 0 when every assertion holds. Any thrown error (a library exception, an
// assertion, a console.error from the library) fails the run with exit code 1.
const assert = require('node:assert/strict');
const fs = require('node:fs');
const path = require('node:path');
const { JSDOM } = require('jsdom');

const [library, scriptFile, scenario = 'default', payloadsFile] = process.argv.slice(2);
const modules = path.join(__dirname, 'node_modules');
const script = fs.readFileSync(scriptFile, 'utf8');
const id = /function (\w+)_create\(/.exec(script)[1];

/** Copies a value from the jsdom realm so deepEqual does not compare prototypes of two realms. */
const plain = (value) => JSON.parse(JSON.stringify(value));

/** Reads a file shipped by an installed npm package. */
const vendor = (file) => fs.readFileSync(path.join(modules, file), 'utf8');

/**
 * jsdom has no canvas: hand Chart.js and ECharts' canvas renderer a 2D context whose methods do nothing and
 * whose measureText returns a fixed width, which is all its layout needs.
 */
function mockCanvas(window) {
    const context = new Proxy({}, {
        get: (target, property) => {
            if (property === 'measureText') return () => ({ width: 10 });
            if (property in target) return target[property];
            // `length` and symbols must stay undefined: Chart.js treats an item
            // with a `length` as an array of canvases.
            return property === 'length' || typeof property === 'symbol' ? undefined : () => {};
        },
        set: (target, property, value) => { target[property] = value; return true; },
    });
    window.HTMLCanvasElement.prototype.getContext = function () {
        context.canvas = this;
        return context;
    };
}

/**
 * jsdom does no layout and implements little of SVG. Give every element a fixed
 * size, and SVG elements the geometry calls FusionCharts makes while rendering.
 */
function mockLayout(window) {
    const size = (property, value) => Object.defineProperty(window.Element.prototype, property, { get: () => value, configurable: true });
    size('clientWidth', 400);
    size('clientHeight', 300);
    // On Element (not only HTMLElement) so SVG nodes get it too; Billboard.js calls toJSON() on the rect.
    window.Element.prototype.getBoundingClientRect = () => {
        const rect = { x: 0, y: 0, top: 0, left: 0, width: 400, height: 300, right: 400, bottom: 300 };
        return { ...rect, toJSON: () => rect };
    };
    const matrix = () => {
        const m = { a: 1, b: 0, c: 0, d: 1, e: 0, f: 0 };
        for (const method of ['multiply', 'translate', 'scale', 'rotate', 'inverse', 'flipX', 'flipY', 'skewX', 'skewY', 'scaleNonUniform', 'rotateFromVector']) m[method] = () => matrix();
        return m;
    };
    const svg = window.SVGElement.prototype;
    window.SVGSVGElement.prototype.createSVGMatrix = matrix;
    svg.getBBox = () => ({ x: 0, y: 0, width: 50, height: 12 });
    svg.getComputedTextLength = () => 50;
    svg.getScreenCTM = () => matrix();
    svg.getCTM = () => matrix();
}

/**
 * What each library needs on the page: its element, the library script(s), and
 * (`root`) the selector of the single wrapper it draws into the element, which
 * the re-run check counts to prove no second chart is left behind.
 */
const libraries = {
    chartjs: {
        element: `<canvas id="${id}" width="400" height="300"></canvas>`,
        load: (window) => { window.eval(vendor('chart.js/dist/chart.umd.min.js')); },
    },
    echarts: {
        element: `<div id="${id}" style="width:400px;height:300px"></div>`,
        load: (window) => {
            window.eval(vendor('echarts/dist/echarts.js'));
            window.eval(vendor('echarts/theme/v5.js'));
        },
    },
    frappe: {
        element: `<div id="${id}"></div>`,
        load: (window) => window.eval(vendor('frappe-charts/dist/frappe-charts.umd.js')),
    },
    fusioncharts: {
        element: `<div id="${id}"></div>`,
        load: (window) => {
            window.eval(vendor('fusioncharts/fusioncharts.js'));
            window.eval(vendor('fusioncharts/fusioncharts.charts.js'));
        },
    },
    highcharts: {
        element: `<div id="${id}" style="width:400px;height:300px"></div>`,
        load: (window) => {
            window.eval(vendor('highcharts/highcharts.js'));
            // Without it Highcharts warns on every chart (a console message, not an error).
            window.eval(vendor('highcharts/modules/accessibility.js'));
        },
    },
    billboard: {
        element: `<div id="${id}" style="width:400px;height:300px"></div>`,
        load: (window) => window.eval(vendor('billboard.js/dist/billboard.pkgd.min.js')),
        root: `#${id} > svg`,
    },
    apexcharts: {
        element: `<div id="${id}" style="width:400px;height:300px"></div>`,
        load: (window) => window.eval(vendor('apexcharts/dist/apexcharts.min.js')),
        root: `#${id} .apexcharts-canvas`,
    },
    lightweightcharts: {
        element: `<div id="${id}" style="width:400px;height:300px"></div>`,
        load: (window) => window.eval(vendor('lightweight-charts/dist/lightweight-charts.standalone.production.js')),
        root: `#${id} .tv-lightweight-charts`,
    },
};

/**
 * Assertions per library and scenario, run once the rendered script has created
 * the chart. They read the library's own resolved state (`chart.options`, ...),
 * so a renamed or removed option in a new major version fails here.
 */
const scenarios = {
    chartjs: {
        default(chart) {
            assert.equal(chart.config.type, 'line');
            assert.deepEqual(plain(chart.data.labels), ['Jan', 'Feb', 'Mar']);
            assert.equal(chart.data.datasets.length, 2);
            assert.equal(chart.options.maintainAspectRatio, false);
            assert.equal(chart.options.scales.y.beginAtZero, true);
            assert.equal(chart.scales.y.min, 0);
        },
        features(chart) {
            assert.equal(chart.options.plugins.legend.display, false);
            assert.equal(chart.options.plugins.legend.position, 'bottom');
            assert.equal(chart.options.plugins.title.display, true);
            assert.equal(chart.options.plugins.title.text, 'Sales');
            assert.equal(chart.options.plugins.title.color, '#333');
            assert.equal(chart.options.plugins.title.font.size, 18);
            assert.equal(chart.options.plugins.title.font.weight, 'normal');
            assert.equal(chart.options.scales.x.display, false);
            assert.equal(chart.options.scales.y.display, false);
            assert.equal(chart.options.indexAxis, 'y');
            assert.equal(chart.options.datasets.bar.barPercentage, 0.5);
            assert.equal(chart.getDatasetMeta(1).controller.options.barPercentage, 0.5);
            assert.equal(chart.getDatasetMeta(0).controller.options.tension, 0.3);
            assert.equal(chart.getDatasetMeta(0).controller.options.borderColor, '#3490DC');
        },
        refreshed(chart) {
            assert.deepEqual(plain(chart.data.labels), ['Apr', 'May']);
            assert.equal(chart.data.datasets.length, 1);
            assert.deepEqual(plain(chart.data.datasets[0].data), [5, 6]);
        },
        radial(chart) {
            assert.equal(chart.config.type, 'radar');
            assert.equal(chart.options.scales.r.display, false);
        },
    },
    echarts: {
        default(chart) {
            const option = chart.getOption();
            assert.deepEqual(plain(option.xAxis[0].data), ['Jan', 'Feb', 'Mar']);
            assert.equal(option.series.length, 2);
            assert.equal(option.legend[0].show, true);
            assert.equal(option.tooltip[0].show, true);
        },
        refreshed(chart) {
            const option = chart.getOption();
            assert.deepEqual(plain(option.xAxis[0].data), ['Apr', 'May']);
            assert.equal(option.series.length, 1);
            assert.deepEqual(plain(option.series[0].data), [5, 6]);
        },
        features(chart) {
            const option = chart.getOption();
            assert.equal(option.title[0].text, 'Sales');
            assert.equal(option.title[0].textStyle.fontWeight, 'normal');
            assert.equal(option.legend[0].show, false);
            assert.equal(option.tooltip[0].show, false);
            assert.equal(option.yAxis[0].name, 'Visits');
            assert.equal(option.toolbox[0].show, true);
            assert.equal(option.series[0].color, '#3490DC');
        },
        theme(chart) {
            // The v5 theme file registers `v5`; the chart must have been
            // initialised with it (its first palette color is #5470c6).
            assert.equal(chart.getOption().color[0], '#5470c6');
        },
    },
    frappe: {
        default(chart) {
            assert.equal(chart.type, 'line');
            assert.deepEqual(plain(chart.data.labels), ['Jan', 'Feb', 'Mar']);
            assert.equal(chart.data.datasets.length, 2);
            assert.equal(chart.barOptions.spaceRatio, 0.75);
            assert.equal(chart.colors[0], '#E3342F');
            assert.equal(chart.parent.querySelectorAll('svg').length, 1);
        },
        refreshed(chart) {
            assert.deepEqual(plain(chart.data.labels), ['Apr', 'May']);
            assert.equal(chart.data.datasets.length, 1);
            assert.deepEqual(plain(chart.data.datasets[0].values), [5, 6]);
        },
        features(chart) {
            assert.equal(chart.title, 'Sales');
            assert.equal(chart.barOptions.stacked, true);
            assert.equal(chart.lineOptions.showDots, false);
            assert.equal(chart.lineOptions.hideLine, true);
            assert.equal(chart.config.isNavigable, true);
            assert.equal(chart.config.valuesOverPoints, true);
        },
    },
    fusioncharts: {
        default(chart) {
            assert.equal(chart.chartType(), 'mscombi2d');
            const source = chart.getChartData('json');
            assert.deepEqual(plain(source.categories[0].category.map((c) => c.label)), ['Jan', 'Feb', 'Mar']);
            assert.equal(source.dataset.length, 2);
            assert.equal(source.chart.bgcolor, '#ffffff');
        },
        refreshed(chart) {
            const source = chart.getChartData('json');
            assert.deepEqual(plain(source.categories[0].category.map((c) => c.label)), ['Apr', 'May']);
            assert.equal(source.dataset.length, 1);
            assert.deepEqual(plain(source.dataset[0].data.map((d) => Number(d.value))), [5, 6]);
        },
        features(chart) {
            // FusionCharts lower-cases attribute names when it parses the data source.
            const source = chart.getChartData('json');
            assert.equal(source.chart.caption, 'Sales');
            assert.equal(source.chart.subcaption, '2024');
            assert.equal(source.chart.yaxisname, 'Visits');
        },
    },
    highcharts: {
        default(chart) {
            assert.deepEqual(plain(chart.xAxis[0].categories), ['Jan', 'Feb', 'Mar']);
            assert.equal(chart.series.length, 2);
            assert.equal(chart.options.credits.enabled, false);
            assert.equal(chart.options.title.text, null);
        },
        refreshed(chart) {
            assert.deepEqual(plain(chart.xAxis[0].categories), ['Apr', 'May']);
            assert.equal(chart.series.length, 1);
            assert.deepEqual(plain(chart.series[0].points.map((point) => point.y)), [5, 6]);
        },
        features(chart) {
            assert.equal(chart.options.title.text, 'Sales');
            assert.equal(chart.options.legend.enabled, false);
            assert.equal(chart.xAxis[0].visible, false);
            assert.equal(chart.yAxis[0].options.title.text, 'Visits');
            assert.equal(chart.xAxis[0].options.labels.rotation, 45);
        },
        pie(chart) {
            assert.equal(chart.series[0].type, 'pie');
            assert.equal(chart.options.plotOptions.pie.innerSize, '70%');
        },
    },
    billboard: {
        default(chart) {
            assert.equal(chart.config('axis.x.type'), 'category');
            assert.deepEqual(plain(chart.config('axis.x.categories')), ['Jan', 'Feb', 'Mar']);
            assert.deepEqual(plain(chart.config('data.types')), { Users: 'line', Orders: 'bar' });
            assert.equal(chart.data().length, 2);
            assert.deepEqual(plain(chart.data('Orders')[0].values.map((point) => point.value)), [3, 2, 0]);
        },
        refreshed(chart) {
            assert.deepEqual(plain(chart.categories()), ['Apr', 'May']);
            assert.equal(chart.data().length, 1);
            assert.deepEqual(plain(chart.data('Users')[0].values.map((point) => point.value)), [5, 6]);
        },
        features(chart) {
            assert.equal(chart.config('title.text'), 'Sales');
            assert.equal(chart.config('legend.show'), false);
            assert.equal(chart.config('legend.position'), 'right');
            assert.equal(chart.config('tooltip.show'), false);
            assert.equal(chart.config('axis.x.show'), false);
            assert.equal(chart.config('axis.y.show'), false);
            assert.equal(chart.config('axis.y.label').text, 'Visits');
            assert.deepEqual(plain(chart.config('color.pattern')), ['#111111', '#222222']);
            assert.equal(chart.config('data.colors').Users, '#3490DC');
            assert.equal(chart.config('data.axes').Orders, 'y2');
        },
        donut(chart) {
            assert.deepEqual(plain(chart.data().map((series) => series.id)), ['Jan', 'Feb', 'Mar']);
            assert.deepEqual(plain(chart.config('data.types')), { Jan: 'donut', Feb: 'donut', Mar: 'donut' });
            assert.equal(chart.config('donut.title'), 'Visits');
            assert.equal(chart.config('data.colors').Feb, '#222222');
        },
    },
    apexcharts: {
        default(chart) {
            const config = chart.w.config;
            assert.equal(config.chart.type, 'line');
            // A line chart's category axis is converted to a numeric one (ApexCharts 8 does it for every
            // non-bar type); the names move to the label formatter, `xaxis.categories` is left empty.
            assert.deepEqual(plain(config.xaxis.labels.formatter.categoryNames), ['Jan', 'Feb', 'Mar']);
            assert.equal(config.series.length, 2);
            assert.deepEqual(plain(config.series[1].data), [3, 2, 0]);
            assert.equal(config.series[1].type, 'bar');
        },
        refreshed(chart) {
            const config = chart.w.config;
            assert.deepEqual(plain(config.xaxis.labels.formatter.categoryNames), ['Apr', 'May']);
            assert.equal(config.series.length, 1);
            assert.deepEqual(plain(config.series[0].data), [5, 6]);
        },
        features(chart) {
            const config = chart.w.config;
            assert.equal(config.title.text, 'Sales');
            assert.equal(config.legend.show, false);
            assert.equal(config.legend.position, 'right');
            assert.equal(config.xaxis.labels.show, false);
            assert.equal(config.yaxis[0].show, false);
            assert.equal(config.yaxis[0].title.text, 'Visits');
            assert.equal(config.chart.stacked, true);
            assert.equal(config.chart.toolbar.show, false);
            assert.equal(config.stroke.curve, 'smooth');
            assert.deepEqual(plain(config.colors), ['#111111', '#222222']);
            assert.equal(config.series[0].color, '#3490DC');
        },
        bar(chart) {
            // Only a bar chart keeps its labels as the resolved `xaxis.categories`.
            const config = chart.w.config;
            assert.equal(config.chart.type, 'bar');
            assert.equal(config.plotOptions.bar.horizontal, true);
            assert.deepEqual(plain(config.xaxis.categories), ['Jan', 'Feb', 'Mar']);
        },
        donut(chart) {
            const config = chart.w.config;
            assert.equal(config.chart.type, 'donut');
            assert.deepEqual(plain(config.series), [1, 2, 3]);
            assert.deepEqual(plain(config.labels), ['Jan', 'Feb', 'Mar']);
        },
    },
    lightweightcharts: {
        default(chart) {
            assert.equal(chart.options().layout.attributionLogo, true);
            assert.equal(chart.options().autoSize, true);
            const series = chart.panes()[0].getSeries();
            assert.deepEqual(plain(series.map((item) => item.seriesType())), ['Line', 'Candlestick']);
            assert.deepEqual(plain(series[0].data().map((point) => [point.time, point.value])), [['2025-01-02', 1], ['2025-01-03', 2], ['2025-01-06', 3]]);
            assert.deepEqual(plain(series[1].data()[0]), { time: '2025-01-02', open: 100, high: 104, low: 99, close: 101 });
        },
        refreshed(chart) {
            const series = chart.panes()[0].getSeries();
            assert.equal(series.length, 1);
            assert.equal(series[0].seriesType(), 'Line');
            assert.deepEqual(plain(series[0].data().map((point) => [point.time, point.value])), [['2025-02-03', 5], ['2025-02-04', 6]]);
        },
        features(chart) {
            const options = chart.options();
            assert.equal(options.layout.attributionLogo, true);
            assert.equal(options.layout.background.color, '#131722');
            assert.equal(options.layout.textColor, '#d1d4dc');
            assert.equal(options.grid.vertLines.visible, false);
            assert.equal(options.grid.horzLines.visible, false);
            assert.equal(options.timeScale.timeVisible, true);
            assert.equal(options.rightPriceScale.visible, false);
            assert.equal(chart.panes().length, 2);
            const [line, candles] = chart.panes()[0].getSeries();
            assert.equal(line.options().color, '#3490DC');
            assert.equal(candles.options().upColor, '#26a69a');
            assert.equal(chart.panes()[1].getSeries()[0].seriesType(), 'Histogram');
        },
        types(chart) {
            const types = chart.panes()[0].getSeries().map((item) => item.seriesType());
            assert.deepEqual(plain(types), ['Area', 'Bar', 'Baseline', 'Histogram']);
        },
    },
};

(async () => {
    const { element, load, root = `#${id} svg, #${id} canvas, canvas#${id}` } = libraries[library];
    const dom = new JSDOM(
        `<!doctype html><html><body><div id="${id}_loader"></div>${element}</body></html>`,
        { runScripts: 'outside-only', pretendToBeVisual: true, url: 'https://example.test/' }
    );
    const { window } = dom;
    mockCanvas(window);
    mockLayout(window);
    // Real libraries log problems with console.error/warn; treat them as failures.
    const problems = [];
    window.console.error = (...args) => problems.push(args.join(' '));
    window.console.warn = (...args) => problems.push(args.join(' '));
    window.ResizeObserver = class { observe() {} unobserve() {} disconnect() {} };
    await new Promise((resolve) => window.addEventListener('load', resolve));
    load(window);

    // FusionCharts renders asynchronously after FusionCharts.ready(); API mode
    // resolves fetch() promises.
    const settle = () => new Promise((resolve) => setTimeout(resolve, 300));
    const payloads = payloadsFile ? JSON.parse(fs.readFileSync(payloadsFile, 'utf8')) : [];
    window.fetch = () => Promise.resolve({ json: () => Promise.resolve(JSON.parse(JSON.stringify(payloads.shift()))) });

    window.eval(script);
    await settle();

    const chart = window[id];
    assert.ok(chart, 'the script did not create window.<id>');
    assert.equal(window[`${id}_rendered`], true);
    assert.equal(window.document.getElementById(`${id}_loader`).style.display, 'none');
    scenarios[library][scenario](chart, window);
    if (payloadsFile) {
        assert.equal(typeof window[`${id}_refresh`], 'function', 'API mode must define <id>_refresh');
        window[`${id}_refresh`]();
        await settle();
        assert.equal(window[id], chart, 'a refresh updates the chart, it does not create a new one');
        scenarios[library].refreshed(chart, window);
    }
    if (!payloadsFile) {
        // Turbo/Livewire re-run the script on a page that already holds a chart.
        window[`${id}_rendered`] = false;
        window[`${id}_load`]();
        await settle();
        assert.notEqual(window[id], chart, 'a re-run builds a new chart');
        assert.equal(window.document.querySelectorAll(root).length, 1, 'a re-run must not leave a second chart in the element');
    }
    assert.deepEqual(problems, [], 'the library reported problems');
    window.close();
})().catch((error) => {
    console.error(error);
    process.exit(1);
});
