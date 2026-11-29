// End-to-end scenarios of charts inside Livewire 4 components, in real Chromium, for all eight libraries: a
// `charts:update` dispatched by a Livewire action, a morphing re-render, `wire:navigate` there and back, and a
// chart that only appears in a later Livewire response.
const { test, expect, LIBRARIES, LABELS, expectRendered, expectLabels } = require('./fixtures');

/** Waits for Livewire to boot and finish its pending requests. */
const livewireIdle = (page) => page.waitForFunction(() => window.Livewire && !document.querySelector('[wire\\:loading]'));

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

        test('a first chart that arrives late renders with charts::livewire in the layout', async ({ page }) => {
            await page.goto(`/livewire/${library}/late?hook=1`);
            await livewireIdle(page);

            await page.click('#show-late');
            await expectRendered(page, 'c2');
            await expectLabels(page, library, 'c2', LABELS[1]);
        });
    });
}

// The documented limit: without any chart on the first load and without charts::livewire in the layout, nothing
// has registered the hook, and the browser never runs the script of an element a morph inserted. If this test
// starts failing, Livewire changed and the UPGRADE.md caveat can go.
test('a first chart that arrives late stays empty without charts::livewire in the layout', async ({ page }) => {
    await page.goto('/livewire/chartjs/late');
    await livewireIdle(page);

    await page.click('#show-late');
    await expect(page.locator('#c2')).toBeAttached();
    await page.waitForTimeout(500);
    expect(await page.evaluate(() => typeof window.c2_create)).toBe('undefined');
});
