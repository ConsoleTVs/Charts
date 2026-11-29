// Raw markdown version of every docs page: /guides/rendering.md next to /guides/rendering/.
// Meant for agents and for the "View as Markdown" link; the content is the page source with absolute links.
import type { APIRoute, GetStaticPaths } from 'astro';
import { getCollection, type CollectionEntry } from 'astro:content';
import { toMarkdown } from '../lib/pages';

export const getStaticPaths = (async () => {
  const entries = await getCollection('docs');
  return entries
    .filter((entry) => entry.id !== '404')
    .map((entry) => ({ params: { slug: entry.id }, props: { entry } }));
}) satisfies GetStaticPaths;

export const GET: APIRoute<{ entry: CollectionEntry<'docs'> }> = ({ props, site }) => {
  return new Response(toMarkdown(props.entry, site ?? 'https://charts.erik.cat'), {
    headers: { 'Content-Type': 'text/markdown; charset=utf-8' },
  });
};
