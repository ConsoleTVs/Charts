// Playwright configuration of the end-to-end tests (tests/js/e2e): real Chromium against the Testbench
// workbench app (testbench.yaml + workbench/) in Chromium, Firefox and WebKit, which loads the libraries from tests/js/node_modules.
// Run with `npm run e2e --prefix tests/js` after `composer install` and `npm ci --prefix tests/js`.
const path = require('node:path');
const { defineConfig, devices } = require('@playwright/test');

const port = 8765;
const baseURL = `http://127.0.0.1:${port}`;

module.exports = defineConfig({
    testDir: './e2e',
    outputDir: './e2e-results',
    fullyParallel: true,
    forbidOnly: !!process.env.CI,
    retries: process.env.CI ? 1 : 0,
    workers: process.env.CI ? 2 : 4,
    reporter: [['list'], ['html', { open: 'never', outputFolder: 'e2e-report' }]],
    use: { baseURL, trace: 'retain-on-failure' },
    projects: [
        { name: 'chromium', use: { ...devices['Desktop Chrome'] } },
        { name: 'firefox', use: { ...devices['Desktop Firefox'] } },
        { name: 'webkit', use: { ...devices['Desktop Safari'] } },
    ],
    webServer: {
        command: `vendor/bin/testbench serve --host=127.0.0.1 --port=${port}`,
        cwd: path.resolve(__dirname, '../..'),
        url: `${baseURL}/plain/chartjs`,
        reuseExistingServer: !process.env.CI,
        // The PHP built-in server is single threaded by default; the tests make parallel requests.
        env: { PHP_CLI_SERVER_WORKERS: '8' },
        timeout: 60_000,
    },
});
