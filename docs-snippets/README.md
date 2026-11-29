# Inertia snippets

This folder holds `render-chart.mjs`, the framework free helper that draws the output of `$chart->toArray()` (an Inertia
prop, a JSON API response) with Chart.js 4 or ECharts 6. It is **tested** against the real libraries
(`tests/js/render-chart.js`, run by `tests/Feature/InertiaPayloadTest.php`), which is why it lives outside the
documentation site. Nothing here is published as a package.

The guide, the `toArray()` payload and the React 19, Vue 3 and Svelte 5 components are in the documentation:
[Inertia](https://charts.erik.cat/integrations/inertia/) (source: `docs/src/content/docs/integrations/inertia.md`). The
documentation build inlines this file's source into that page, so the page and the file cannot drift.

Copy `render-chart.mjs` into your front end next to the framework component you need. To change the helper, edit it here
and keep `tests/js/render-chart.js` green.
