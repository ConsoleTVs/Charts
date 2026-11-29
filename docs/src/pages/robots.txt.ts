// /robots.txt: allows everything and points crawlers at the sitemap that Starlight generates from `site`.
import type { APIRoute } from 'astro';
import { absoluteUrl } from '../lib/pages';

export const GET: APIRoute = ({ site }) => {
  const origin = site ?? new URL('https://charts.erik.cat');
  return new Response(`User-agent: *\nAllow: /\n\nSitemap: ${absoluteUrl(origin, 'sitemap-index.xml')}\n`, {
    headers: { 'Content-Type': 'text/plain; charset=utf-8' },
  });
};
