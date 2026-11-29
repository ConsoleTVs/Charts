// /llms-6.x.txt: every page of the archived 6.x documentation concatenated as markdown, without the changelog.
import type { APIRoute } from 'astro';
import { absoluteUrl, entriesOf, markdownPath, toMarkdown } from '../lib/pages';

export const GET: APIRoute = async ({ site }) => {
  const origin = site ?? new URL('https://charts.erik.cat');
  const entries = (await entriesOf('v6')).filter((entry) => entry.id !== 'v6/project/changelog');
  const parts = entries.map(
    (entry) => `<!-- Source: ${absoluteUrl(origin, markdownPath(entry.id))} -->\n\n${toMarkdown(entry, origin)}`,
  );
  return new Response(parts.join('\n---\n\n'), { headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
};
