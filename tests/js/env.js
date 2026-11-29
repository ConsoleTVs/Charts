// Shared jsdom helpers of the real-library tests (real.js, render-chart.js): reading files of the installed npm
// packages and faking the browser features jsdom lacks (canvas, layout, SVG geometry).
const fs = require('node:fs');
const path = require('node:path');

const modules = path.join(__dirname, 'node_modules');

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

module.exports = { plain, vendor, mockCanvas, mockLayout };
