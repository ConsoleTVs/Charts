// Generates the raster assets in public/ (favicon, touch icons, social card) from inline SVG with sharp.
// Run `npm run assets` after changing the logo or the card text; the PNGs are committed so a normal build needs
// no extra step. Fonts in the card are generic system fonts: the SVG is rasterised once, here, not at runtime.
import { mkdir } from 'node:fs/promises';
import sharp from 'sharp';

const icon = (size, padding = 0) => `
<svg xmlns="http://www.w3.org/2000/svg" width="${size}" height="${size}" viewBox="${-padding} ${-padding} ${32 + padding * 2} ${32 + padding * 2}">
  <rect x="${-padding}" y="${-padding}" width="${32 + padding * 2}" height="${32 + padding * 2}" fill="#4f46e5"/>
  <rect width="32" height="32" rx="${padding ? 0 : 8}" fill="#4f46e5"/>
  <rect x="6.5" y="17" width="4.5" height="8.5" rx="1.25" fill="#fff"/>
  <rect x="13.75" y="11" width="4.5" height="14.5" rx="1.25" fill="#fff"/>
  <rect x="21" y="6.5" width="4.5" height="19" rx="1.25" fill="#c7d2fe"/>
</svg>`;

const card = `
<svg xmlns="http://www.w3.org/2000/svg" width="1200" height="630" viewBox="0 0 1200 630">
  <defs>
    <linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">
      <stop offset="0" stop-color="#1e1b4b"/>
      <stop offset="1" stop-color="#312e81"/>
    </linearGradient>
  </defs>
  <rect width="1200" height="630" fill="url(#bg)"/>
  <g transform="translate(90 90) scale(5)">
    <rect width="32" height="32" rx="8" fill="#4f46e5"/>
    <rect x="6.5" y="17" width="4.5" height="8.5" rx="1.25" fill="#fff"/>
    <rect x="13.75" y="11" width="4.5" height="14.5" rx="1.25" fill="#fff"/>
    <rect x="21" y="6.5" width="4.5" height="19" rx="1.25" fill="#c7d2fe"/>
  </g>
  <text x="90" y="350" font-family="Helvetica, Arial, sans-serif" font-size="92" font-weight="700" fill="#ffffff">Charts for Laravel</text>
  <text x="90" y="425" font-family="Helvetica, Arial, sans-serif" font-size="38" fill="#c7d2fe">Write charts in PHP. Render them with</text>
  <text x="90" y="475" font-family="Helvetica, Arial, sans-serif" font-size="38" fill="#c7d2fe">Chart.js, ECharts, Highcharts and five more.</text>
  <text x="90" y="560" font-family="Menlo, Consolas, monospace" font-size="30" fill="#a5b4fc">composer require consoletvs/charts</text>
</svg>`;

await mkdir(new URL('../public/', import.meta.url), { recursive: true });
const out = (name) => new URL(`../public/${name}`, import.meta.url).pathname;

await sharp(Buffer.from(icon(32))).png().toFile(out('favicon-32.png'));
await sharp(Buffer.from(icon(180, 3))).png().toFile(out('apple-touch-icon.png'));
await sharp(Buffer.from(icon(192))).png().toFile(out('icon-192.png'));
await sharp(Buffer.from(icon(512))).png().toFile(out('icon-512.png'));
await sharp(Buffer.from(card)).png().toFile(out('og.png'));
console.log('assets written to public/');
