// /site.webmanifest: name, colors and icons for "add to home screen". Built from `base` so sub path deploys work.
import type { APIRoute } from 'astro';
import { basePath } from '../lib/pages';

export const GET: APIRoute = () =>
  new Response(
    JSON.stringify({
      name: 'Charts for Laravel',
      short_name: 'Charts',
      description: 'Documentation of the consoletvs/charts Laravel package.',
      start_url: `${basePath}/`,
      scope: `${basePath}/`,
      display: 'standalone',
      background_color: '#ffffff',
      theme_color: '#4f46e5',
      icons: [
        { src: `${basePath}/icon-192.png`, sizes: '192x192', type: 'image/png' },
        { src: `${basePath}/icon-512.png`, sizes: '512x512', type: 'image/png' },
        { src: `${basePath}/favicon.svg`, sizes: 'any', type: 'image/svg+xml' },
      ],
    }),
    { headers: { 'Content-Type': 'application/manifest+json; charset=utf-8' } },
  );
