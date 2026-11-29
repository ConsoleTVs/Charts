// Astro + Starlight configuration of the Charts documentation site.
//
// Everything deployment specific comes from the environment, so the same build works on any static host and the
// folder can be moved elsewhere:
//   DOCS_SITE_URL           public origin, used for canonical URLs, the sitemap, llms.txt (default https://charts.erik.cat)
//   DOCS_BASE               path prefix when the site is not served from the domain root, e.g. /charts (default /)
//   PUBLIC_PLAUSIBLE_DOMAIN enables the optional Plausible analytics script (off when unset)
//   PUBLIC_PLAUSIBLE_SRC    script URL for self hosted Plausible (default https://plausible.io/js/script.js)
//   DOCS_LINKS_VALIDATOR=0  skips the internal link validator (faster dev builds)
import { defineConfig } from 'astro/config';
import { unified } from '@astrojs/markdown-remark';
import starlight from '@astrojs/starlight';
import starlightLinksValidator from 'starlight-links-validator';
import starlightVersions from 'starlight-versions';
import remarkBaseLinks from './src/lib/remark-base-links.mjs';

const site = (process.env.DOCS_SITE_URL ?? 'https://charts.erik.cat').replace(/\/+$/, '');
const rawBase = process.env.DOCS_BASE ?? '/';
const base = rawBase === '/' ? '/' : `/${rawBase.replace(/^\/+|\/+$/g, '')}`;
const withBase = (path) => `${base === '/' ? '' : base}${path}`;

const repo = 'https://github.com/ConsoleTVs/Charts';
const plausibleDomain = process.env.PUBLIC_PLAUSIBLE_DOMAIN;
const description =
  'Charts is a Laravel package that renders charts from PHP with Chart.js, ECharts, Highcharts, ApexCharts, Billboard.js, Frappe, FusionCharts and Lightweight Charts, with Livewire live updates and Inertia support.';

/** @type {import('@astrojs/starlight/types').HeadConfig[]} */
const head = [
  // Icons and manifest. The SVG is the primary icon; PNGs cover browsers and platforms that need a raster.
  { tag: 'link', attrs: { rel: 'icon', href: withBase('/favicon.svg'), type: 'image/svg+xml' } },
  { tag: 'link', attrs: { rel: 'icon', href: withBase('/favicon-32.png'), type: 'image/png', sizes: '32x32' } },
  { tag: 'link', attrs: { rel: 'apple-touch-icon', href: withBase('/apple-touch-icon.png'), sizes: '180x180' } },
  { tag: 'link', attrs: { rel: 'manifest', href: withBase('/site.webmanifest') } },
  { tag: 'meta', attrs: { name: 'theme-color', content: '#4f46e5' } },
  // Social cards. Starlight already writes og:title, og:description, og:url, og:type and the canonical link.
  { tag: 'meta', attrs: { property: 'og:site_name', content: 'Charts for Laravel' } },
  { tag: 'meta', attrs: { property: 'og:locale', content: 'en_US' } },
  { tag: 'meta', attrs: { property: 'og:image', content: `${site}${withBase('/og.png')}` } },
  { tag: 'meta', attrs: { property: 'og:image:width', content: '1200' } },
  { tag: 'meta', attrs: { property: 'og:image:height', content: '630' } },
  { tag: 'meta', attrs: { property: 'og:image:alt', content: 'Charts: charts for Laravel, written in PHP' } },
  { tag: 'meta', attrs: { name: 'twitter:image', content: `${site}${withBase('/og.png')}` } },
  { tag: 'meta', attrs: { name: 'description', content: description } },
];

// Analytics are opt in: nothing is requested from a third party unless the variable is set at build time.
if (plausibleDomain) {
  head.push({
    tag: 'script',
    attrs: {
      defer: true,
      'data-domain': plausibleDomain,
      src: process.env.PUBLIC_PLAUSIBLE_SRC ?? 'https://plausible.io/js/script.js',
    },
  });
}

export default defineConfig({
  site,
  base,
  trailingSlash: 'always',
  markdown: { processor: unified({ remarkPlugins: [[remarkBaseLinks, { base }]] }) },
  integrations: [
    starlight({
      title: 'Charts for Laravel',
      description,
      logo: { src: './src/assets/logo.svg', alt: 'Charts' },
      favicon: '/favicon.svg',
      head,
      social: [{ icon: 'github', label: 'GitHub', href: repo }],
      editLink: { baseUrl: `${repo}/edit/main/docs/` },
      lastUpdated: true,
      pagination: true,
      credits: false,
      // Wrap long code lines: a horizontally scrollable block is a keyboard accessibility problem (axe) and awkward on phones.
      expressiveCode: { defaultProps: { wrap: true } },
      disable404Route: true, // src/pages/404.astro is the custom 404 page
      tableOfContents: { minHeadingLevel: 2, maxHeadingLevel: 3 },
      customCss: ['./src/styles/fonts.css', './src/styles/theme.css'],
      components: { EditLink: './src/components/EditLink.astro' },
      routeMiddleware: './src/routeData.ts',
      sidebar: [
        { label: 'Getting started', items: [{ autogenerate: { directory: 'getting-started' } }] },
        { label: 'Guides', items: [{ autogenerate: { directory: 'guides' } }] },
        { label: 'Libraries', items: [{ autogenerate: { directory: 'libraries' } }] },
        { label: 'Integrations', items: [{ autogenerate: { directory: 'integrations' } }] },
        { label: 'Reference', items: [{ autogenerate: { directory: 'reference' } }] },
        { label: 'Upgrading', items: [{ autogenerate: { directory: 'upgrading' } }] },
        { label: 'Project', items: [{ autogenerate: { directory: 'project' } }] },
      ],
      plugins: [
        starlightVersions({
          current: { label: '8.x (latest)' },
          versions: [{ slug: 'v6', label: '6.x' }],
        }),
        ...(process.env.DOCS_LINKS_VALIDATOR === '0'
          ? []
          : [
              starlightLinksValidator({
                errorOnRelativeLinks: false,
                errorOnInvalidHashes: true,
                // Raw markdown and llms files are endpoints, not pages.
                exclude: ['/llms*.txt', '/robots.txt', '/sitemap*.xml', '/**/*.md', '/*.md'],
              }),
            ]),
      ],
    }),
  ],
});
