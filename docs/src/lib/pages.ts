// Shared helpers for the raw markdown and llms.txt endpoints and the route middleware.
import { getCollection, type CollectionEntry } from 'astro:content';

/** Path prefix of the site (`/` or `/prefix`) without a trailing slash, `''` for the root. */
export const basePath = import.meta.env.BASE_URL === '/' ? '' : import.meta.env.BASE_URL.replace(/\/+$/, '');

/** Slug of the archived version, the one directory under `src/content/docs` that holds a second copy of the docs. */
export const ARCHIVED_VERSION = 'v6';

/** Order of the top level groups, the same order as the sidebar in astro.config.mjs. */
const GROUP_ORDER = ['getting-started', 'guides', 'libraries', 'integrations', 'reference', 'upgrading', 'project'];

/**
 * Path of the raw markdown version of a docs entry, relative to the site root, without a leading slash.
 * `guides/rendering` gives `guides/rendering.md`; the home page of 8.x is `index.md` and the one of 6.x is `v6.md`.
 */
export function markdownPath(id: string): string {
  return `${id}.md`;
}

/** Absolute URL of a path of this site (`path` without a leading slash), honouring `site` and `base`. */
export function absoluteUrl(site: URL | string, path: string): string {
  return `${String(site).replace(/\/+$/, '')}${basePath}/${path}`;
}

/** Docs entries of one version, in reading order (sidebar group, then `sidebar.order`, then id). */
export async function entriesOf(version: 'latest' | typeof ARCHIVED_VERSION): Promise<CollectionEntry<'docs'>[]> {
  const all = await getCollection('docs');
  const inVersion = all.filter((entry) => {
    if (entry.id === '404') return false;
    const archived = entry.id === ARCHIVED_VERSION || entry.id.startsWith(`${ARCHIVED_VERSION}/`);
    return version === 'latest' ? !archived : archived;
  });
  const rank = (entry: CollectionEntry<'docs'>) => {
    const group = entry.id.replace(new RegExp(`^${ARCHIVED_VERSION}/?`), '').split('/')[0];
    const index = GROUP_ORDER.indexOf(group);
    return index === -1 ? -1 : index;
  };
  return inVersion.sort(
    (a, b) =>
      rank(a) - rank(b) ||
      (a.data.sidebar?.order ?? 999) - (b.data.sidebar?.order ?? 999) ||
      a.id.localeCompare(b.id),
  );
}

/**
 * Turns the source of a docs page into plain markdown for agents: adds the title and description, drops MDX
 * imports and JSX, and rewrites root relative links to absolute URLs of the raw markdown version.
 */
export function toMarkdown(entry: CollectionEntry<'docs'>, site: URL | string): string {
  const body = (entry.body ?? '')
    .replace(/^import .*$/gm, '')
    .replace(/<LinkCard\s+title="([^"]*)"\s+href="([^"]*)"(?:\s+description="([^"]*)")?\s*\/>/g, (_m, title: string, href: string, text = '') => `- [${title}](${href})${text ? `: ${text}` : ''}`)
    .replace(/<Card\s+title="([^"]*)"[^>]*>/g, '### $1\n')
    .replace(/<\/?(?:Card|CardGrid|Steps|Tabs|TabItem|Aside)\b[^>]*>/g, '')
    .replace(/\]\((\/[^)\s#]*)(#[^)\s]*)?\)/g, (_match, path: string, hash = '') => {
      if (/\.(txt|md|xml|png|svg|ico|webmanifest)$/.test(path)) return `](${absoluteUrl(site, path.slice(1))}${hash})`;
      const clean = path.replace(/^\/+|\/+$/g, '');
      return `](${absoluteUrl(site, clean === '' ? 'index.md' : `${clean}.md`)}${hash})`;
    })
    .replace(/\n{3,}/g, '\n\n')
    .trim();
  const description = entry.data.description ? `\n\n> ${entry.data.description}` : '';
  return `# ${entry.data.title}${description}\n\n${body}\n`;
}
