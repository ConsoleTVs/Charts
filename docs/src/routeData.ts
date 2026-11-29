// Starlight route middleware: adds the per page head tags Starlight does not write itself.
//
//  - JSON-LD: a BreadcrumbList on every page, plus WebSite and SoftwareSourceCode on the home pages.
//  - A `rel="alternate"` link to the raw markdown version of the page (see src/pages/[...slug].md.ts).
//
// Starlight already emits the canonical link, og:title, og:description, og:url, og:type and the twitter card, and the
// default social image comes from the global `head` in astro.config.mjs.
import { defineRouteMiddleware } from '@astrojs/starlight/route-data';
import type { StarlightRouteData } from '@astrojs/starlight/route-data';
import { absoluteUrl, basePath, markdownPath } from './lib/pages';

type SidebarEntry = StarlightRouteData['sidebar'][number];

/** Returns the deepest sidebar group that contains the current page, with the URL of its first link. */
function findGroup(entries: SidebarEntry[]): { label: string; href: string } | undefined {
  for (const entry of entries) {
    if (entry.type !== 'group') continue;
    if (!JSON.stringify(entry.entries).includes('"isCurrent":true')) continue;
    return findGroup(entry.entries) ?? firstLink(entry);
  }
  return undefined;
}

function firstLink(group: Extract<SidebarEntry, { type: 'group' }>): { label: string; href: string } | undefined {
  for (const entry of group.entries) {
    if (entry.type === 'link') return { label: group.label, href: entry.href };
  }
  return undefined;
}

/** Serialises JSON-LD so a `</script>` or `<!--` inside a value cannot end the tag. */
const jsonLd = (data: unknown) => JSON.stringify(data).replace(/</g, '\\u003c');

export const onRequest = defineRouteMiddleware((context) => {
  const route = context.locals.starlightRoute;
  const site = context.site ?? new URL('https://charts.erik.cat');
  const pageUrl = new URL(context.url.pathname, site).href;
  const homeUrl = absoluteUrl(site, '');
  const isHome = route.entry.id === 'index' || route.entry.id === 'v6';

  route.head.push({
    tag: 'link',
    attrs: { rel: 'alternate', type: 'text/markdown', href: `${basePath}/${markdownPath(route.entry.id)}` },
  });

  const crumbs = [{ name: 'Charts for Laravel', url: homeUrl }];
  const group = isHome ? undefined : findGroup(route.sidebar);
  if (group) crumbs.push({ name: group.label, url: new URL(group.href, site).href });
  if (!isHome) crumbs.push({ name: route.entry.data.title, url: pageUrl });

  const graph: Record<string, unknown>[] = [
    {
      '@context': 'https://schema.org',
      '@type': 'BreadcrumbList',
      itemListElement: crumbs.map((crumb, index) => ({
        '@type': 'ListItem',
        position: index + 1,
        name: crumb.name,
        item: crumb.url,
      })),
    },
  ];

  if (isHome) {
    graph.push(
      {
        '@context': 'https://schema.org',
        '@type': 'WebSite',
        name: 'Charts for Laravel',
        url: homeUrl,
        inLanguage: 'en',
      },
      {
        '@context': 'https://schema.org',
        '@type': 'SoftwareSourceCode',
        name: 'consoletvs/charts',
        codeRepository: 'https://github.com/ConsoleTVs/Charts',
        programmingLanguage: 'PHP',
        runtimePlatform: 'Laravel',
        license: 'https://opensource.org/licenses/MIT',
        url: homeUrl,
        description: 'A Laravel package that renders charts from PHP with eight JavaScript charting libraries.',
      },
    );
  }

  for (const data of graph) {
    route.head.push({ tag: 'script', attrs: { type: 'application/ld+json' }, content: jsonLd(data) });
  }
});
