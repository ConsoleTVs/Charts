// End-to-end scenarios on plain (non Livewire) pages, in real Chromium, for all eight libraries: first render,
// API mode with `<id>_refresh()`, the `charts:update` browser event, a script executed twice, and cross-document
// view transitions between two chart pages.
const { test, expect, LIBRARIES, LABELS, expectRendered, expectLabels } = require('./fixtures');

for (const library of LIBRARIES) {
    test.describe(library, () => {
        test('plain page renders the chart without console errors', async ({ page }) => {
            await page.goto(`/plain/${library}`);
            await expectRendered(page, 'c1');
            await expectLabels(page, library, 'c1', LABELS[1]);
        });

        test('API mode loads the data and <id>_refresh(url) swaps labels and datasets', async ({ page }) => {
            await page.goto(`/plain/${library}?api=1`);
            await expectRendered(page, 'c1');
            await expectLabels(page, library, 'c1', LABELS[1]);

            await page.evaluate((url) => window.c1_refresh(url), `/api/${library}?set=2`);
            await expectLabels(page, library, 'c1', LABELS[2]);
            expect(await page.evaluate(() => document.getElementById('c1_loader').style.display)).toBe('none');
        });

        test('the charts:update event updates the chart in place and ignores other ids', async ({ page, request }) => {
            await page.goto(`/plain/${library}`);
            await expectRendered(page, 'c1');
            await page.evaluate(() => { window.__first = window.c1; });
            const payload = await (await request.get(`/payload/${library}?set=2`)).json();

            await page.evaluate((detail) => window.dispatchEvent(new CustomEvent('charts:update', { detail: { ...detail, id: 'other' } })), payload);
            await expectLabels(page, library, 'c1', LABELS[1]);

            await page.evaluate((detail) => window.dispatchEvent(new CustomEvent('charts:update', { detail })), payload);
            await expectLabels(page, library, 'c1', LABELS[2]);
            expect(await page.evaluate(() => window.c1 === window.__first)).toBe(true);
        });

        test('executing the script twice raises no error and keeps one chart', async ({ page }) => {
            await page.goto(`/plain/${library}`);
            await expectRendered(page, 'c1');
            const measure = () => page.evaluate(() => ({
                children: document.getElementById('c1').children.length,
                instances: window.Chart ? Object.keys(window.Chart.instances).length : 0,
            }));
            const before = await measure();
            await page.evaluate(() => { window.__first = window.c1; });

            // What Turbo and Livewire do when they swap in a copy of the page: run the same script text again.
            await page.evaluate(() => {
                const original = document.querySelector('#host script:last-of-type');
                const copy = document.createElement('script');
                copy.text = original.textContent;
                document.body.appendChild(copy);
            });
            await page.evaluate(() => window.dispatchEvent(new Event('load')));
            await page.evaluate(() => document.dispatchEvent(new Event('turbo:load')));

            await expectRendered(page, 'c1');
            expect(await measure()).toEqual(before);
            expect(await page.evaluate(() => window.c1 === window.__first)).toBe(true);
            await expectLabels(page, library, 'c1', LABELS[1]);
        });

        test('cross-document view transitions between two chart pages render both charts', async ({ page, browserName }) => {
            // Firefox has no cross-document view transitions (`@view-transition`, `pagereveal`); the navigation itself
            // still works and is covered by every other test, so only this scenario is skipped there.
            test.skip(browserName === 'firefox', 'Firefox does not support cross-document view transitions');
            await page.goto(`/vt/${library}/1`);
            await expectRendered(page, 'vt1');

            await page.click('#other');
            await page.waitForURL(`**/vt/${library}/2`);
            await expectRendered(page, 'vt2');
            await expectLabels(page, library, 'vt2', LABELS[1]);
            // The browser really ran a cross-document transition for this navigation.
            expect(await page.evaluate(() => sessionStorage.getItem('viewTransition'))).toBe('yes');

            await page.goBack();
            await page.waitForURL(`**/vt/${library}/1`);
            await expectRendered(page, 'vt1');
        });
    });
}
