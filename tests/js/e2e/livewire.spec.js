// End-to-end scenarios of charts inside Livewire 4 components, in real Chromium, for all eight libraries: a
// `charts:update` dispatched by a Livewire action, a morphing re-render, `wire:navigate` there and back, and a
// chart that only appears in a later Livewire response.
const { test, expect, LIBRARIES, LABELS, expectRendered, expectLabels } = require('./fixtures');

/** Waits for Livewire to boot and finish its pending requests. */
const livewireIdle = (page) => page.waitForFunction(() => window.Livewire && !document.querySelector('[wire\\:loading]'));

/** How many scripts on the page register the charts::livewire hook (injection and manual include must not double up). */
const hookScripts = (page) => page.evaluate(() => [...document.scripts].filter((script) => script.textContent.includes('window.chartsLivewire = true')).length);

for (const library of LIBRARIES) {
    test.describe(`livewire ${library}`, () => {
        test('a Livewire action dispatching charts:update updates the chart without re-creating it', async ({ page }) => {
            await page.goto(`/livewire/${library}/a`);
            await expectRendered(page, 'c1');
            await livewireIdle(page);
            await page.evaluate(() => {
                window.__first = window.c1;
                window.__element = document.getElementById('c1');
            });

            await page.click('#push');
            await expectLabels(page, library, 'c1', LABELS[2]);
            expect(await page.evaluate(() => window.c1 === window.__first && document.getElementById('c1') === window.__element)).toBe(true);
        });

        test('a component re-render (morph) keeps the same chart', async ({ page }) => {
            await page.goto(`/livewire/${library}/a`);
            await expectRendered(page, 'c1');
            await livewireIdle(page);
            await page.evaluate(() => {
                window.__first = window.c1;
                window.__element = document.getElementById('c1');
            });

            await page.click('#rerender');
            await expect(page.locator('#ticks')).toHaveText('1');
            await expectRendered(page, 'c1');
            expect(await page.evaluate(() => window.c1 === window.__first && document.getElementById('c1') === window.__element)).toBe(true);
            await expectLabels(page, library, 'c1', LABELS[1]);
        });

        test('wire:navigate to another chart page and back renders both', async ({ page }) => {
            await page.goto(`/livewire/${library}/a`);
            await expectRendered(page, 'c1');
            await livewireIdle(page);
            await page.evaluate(() => { window.__spa = 'yes'; });

            await page.click('#navigate');
            await page.waitForURL(`**/livewire/${library}/b`);
            await expectRendered(page, 'c3');
            await expectLabels(page, library, 'c3', LABELS[2]);
            // Proves it was a wire:navigate (no full page load).
            expect(await page.evaluate(() => window.__spa)).toBe('yes');

            await page.click('#back');
            await page.waitForURL(`**/livewire/${library}/a`);
            await expectRendered(page, 'c1');
            await expectLabels(page, library, 'c1', LABELS[1]);
        });

        test('a chart inserted by a later Livewire morph renders when another chart is on the page', async ({ page }) => {
            await page.goto(`/livewire/${library}/a`);
            await expectRendered(page, 'c1');
            await livewireIdle(page);

            await page.click('#show-late');
            await expect(page.locator('#c2_loader, #c2').first()).toBeAttached();
            await expectRendered(page, 'c2');
            await expectLabels(page, library, 'c2', LABELS[1]);
        });

        test('a first chart that arrives late renders: the hook is injected automatically', async ({ page }) => {
            await page.goto(`/livewire/${library}/late`);
            await livewireIdle(page);
            expect(await hookScripts(page)).toBe(1);

            await page.click('#show-late');
            await expectRendered(page, 'c2');
            await expectLabels(page, library, 'c2', LABELS[1]);
        });

        test('the manual @include of charts::livewire is idempotent with the injected hook', async ({ page }) => {
            await page.goto(`/livewire/${library}/late?hook=1`);
            await livewireIdle(page);
            expect(await hookScripts(page)).toBe(1);

            await page.click('#show-late');
            await expectRendered(page, 'c2');
            await expectLabels(page, library, 'c2', LABELS[1]);
        });
    });
}
