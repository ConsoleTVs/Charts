// Accessibility and "no external requests" check over the built site (run `npm run build` first).
//
// Serves dist/ from a tiny static server, opens every HTML page in Chromium, runs axe-core (WCAG 2.0/2.1 A and AA
// rules) in the light theme and, for the home page and one content page, in the dark theme too, and fails when
//  - axe reports a violation, or
//  - a page requests anything that is not served by the local server (fonts, analytics, CDNs).
//
// Needs a browser once: `npx playwright install chromium` (CI installs it with its system dependencies).
// Usage: node scripts/a11y.mjs [--limit N]   (limit is for quick local runs)
import { createServer } from 'node:http';
import { readFile, readdir, stat } from 'node:fs/promises';
import { extname, join, resolve } from 'node:path';
import { AxeBuilder } from '@axe-core/playwright';
import { chromium } from 'playwright';

const dist = resolve(import.meta.dirname, '../dist');
const limitArg = process.argv.indexOf('--limit');
const limit = limitArg === -1 ? Infinity : Number(process.argv[limitArg + 1]);
const types = {
  '.html': 'text/html; charset=utf-8',
  '.css': 'text/css',
  '.js': 'text/javascript',
  '.svg': 'image/svg+xml',
  '.png': 'image/png',
  '.json': 'application/json',
  '.woff2': 'font/woff2',
  '.txt': 'text/plain',
  '.xml': 'application/xml',
  '.webmanifest': 'application/manifest+json',
  '.md': 'text/markdown',
};

/** Lists every `index.html` and `*.html` below `dir` as a URL path. */
async function pages(dir, prefix = '') {
  const out = [];
  for (const entry of await readdir(dir, { withFileTypes: true })) {
    if (entry.isDirectory()) out.push(...(await pages(join(dir, entry.name), `${prefix}/${entry.name}`)));
    else if (entry.name.endsWith('.html')) out.push(entry.name === 'index.html' ? `${prefix}/` : `${prefix}/${entry.name}`);
  }
  return out;
}

const server = createServer(async (request, response) => {
  const path = decodeURIComponent(new URL(request.url ?? '/', 'http://localhost').pathname);
  let file = join(dist, path);
  if (!file.startsWith(dist)) return response.writeHead(403).end();
  try {
    if ((await stat(file)).isDirectory()) file = join(file, 'index.html');
    response.writeHead(200, { 'Content-Type': types[extname(file)] ?? 'application/octet-stream' });
    response.end(await readFile(file));
  } catch {
    response.writeHead(404).end('not found');
  }
});
await new Promise((done) => server.listen(0, '127.0.0.1', done));
const origin = `http://127.0.0.1:${server.address().port}`;

const urls = (await pages(dist)).sort().slice(0, limit);
const browser = await chromium.launch();
const failures = [];

for (const [index, path] of urls.entries()) {
  // Dark theme is audited on the home page and a few content pages; every page is audited in the light theme.
  const themes = index < 4 || path === '/' ? ['light', 'dark'] : ['light'];
  for (const theme of themes) {
    const context = await browser.newContext({ colorScheme: theme });
    await context.addInitScript((value) => localStorage.setItem('starlight-theme', value), theme);
    const page = await context.newPage();
    const external = [];
    page.on('request', (req) => {
      if (!req.url().startsWith(origin) && !req.url().startsWith('data:')) external.push(req.url());
    });
    await page.goto(`${origin}${path}`, { waitUntil: 'networkidle' });
    // label-content-name-mismatch is disabled for one upstream reason: Starlight's search button has aria-label
    // "Search" while its visible text also lists the "Ctrl K" shortcut. Everything else must pass.
    const { violations } = await new AxeBuilder({ page })
      .withTags(['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa'])
      .disableRules(['label-content-name-mismatch'])
      .analyze();
    for (const violation of violations) {
      failures.push(`${path} [${theme}] ${violation.id}: ${violation.help} (${violation.nodes.length} node(s)) ${violation.nodes[0]?.target}`);
    }
    for (const url of external) failures.push(`${path} [${theme}] external request: ${url}`);
    await context.close();
  }
}

await browser.close();
server.close();

if (failures.length > 0) {
  console.error(`${failures.length} problem(s):\n${failures.join('\n')}`);
  process.exit(1);
}
console.log(`axe: ${urls.length} pages, no violations, no external requests`);
