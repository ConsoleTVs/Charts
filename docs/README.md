# Charts documentation site

The documentation of [consoletvs/charts](https://github.com/ConsoleTVs/Charts), built with
[Astro](https://astro.build) and [Starlight](https://starlight.astro.build). It has two versions: **8.x** (latest, at the
site root) and **6.x** (the maintenance line, under `/v6/`), with a version selector in the header.

Everything in this folder is self contained apart from one input: the generated pages read the PHP source and the
repository documents next to it (see [Generated content](#generated-content)). It has no relationship with Composer: the
folder is `export-ignore`d, so it is not part of the package archive.

## Develop

Node.js is pinned in `.nvmrc` (the current release at the time of writing) and `package.json` `engines`.

```bash
cd docs
nvm use            # or any Node >= 26.9
npm ci
npm run dev        # http://localhost:4321, regenerates the generated pages first
```

| Command | What it does |
| --- | --- |
| `npm run dev` | Dev server with hot reload. |
| `npm run build` | Generates the generated pages, builds `dist/`, validates every internal link (strict), builds the search index and the sitemap. |
| `npm run preview` | Serves `dist/` locally. |
| `npm run check` | `astro check`: type check of the Astro and TypeScript files. |
| `npm run generate` | Regenerates the generated pages only. `npm run generate:check` fails when a committed file is stale (used by CI). |
| `npm run a11y` | axe-core (WCAG 2 A and AA) over every built page, light and dark theme, and a check that no page makes an external request. Needs `npm run build` and, once, `npx playwright install chromium`. |
| `npm run assets` | Regenerates the PNG icons and the social card in `public/` from inline SVG (only after changing the logo or card text). |

`DOCS_LINKS_VALIDATOR=0 npm run build` skips the link validator for a faster local build.

## Environment variables

All optional. They are read at build time.

| Variable | Default | Purpose |
| --- | --- | --- |
| `DOCS_SITE_URL` | `https://charts.erik.cat` | Public origin of the site. Used for canonical URLs, Open Graph, JSON-LD, the sitemap, `robots.txt` and the links of `llms.txt`. |
| `DOCS_BASE` | `/` | Path prefix when the site is served from a sub path, for example `/charts` for `https://user.github.io/charts/`. |
| `PUBLIC_PLAUSIBLE_DOMAIN` | unset | Turns on [Plausible](https://plausible.io) analytics with this site domain. **Off by default**: without it the site makes no third party request at all. |
| `PUBLIC_PLAUSIBLE_SRC` | `https://plausible.io/js/script.js` | Script URL for a self hosted Plausible. |
| `DOCS_LINKS_VALIDATOR` | enabled | Set to `0` to skip the internal link validator. |
| `CHARTS_REPO_ROOT` | `..` | Checkout of the 8.x line that the generator reads (`src/`, `docs-snippets/`, `CHANGELOG.md`, `UPGRADE.md`, `SECURITY.md`). |
| `CHARTS_6X_ROOT` | unset | Checkout of the `6.x` branch; when set the generator also refreshes the 6.x helper tables and changelog. |

## Structure

```
docs/
  astro.config.mjs        site, base, Starlight, plugins, head tags (icons, Open Graph), analytics hook
  src/content/docs/       the 8.x pages (the site root)
  src/content/docs/v6/    the 6.x pages (the archived version, /v6/)
  src/content/versions/   sidebar of the 6.x version
  src/pages/              404, robots.txt, llms*.txt, the raw markdown endpoint, web manifest
  src/routeData.ts        per page JSON-LD (BreadcrumbList; WebSite and SoftwareSourceCode on the home pages)
  src/components/         EditLink override: "View as Markdown" and "Copy page as Markdown"
  src/styles/             fonts (self hosted @fontsource) and the theme tweaks
  src/lib/                the page helpers and the remark plugin that applies `base` to root relative links
  scripts/                generate.mjs, a11y.mjs, make-assets.mjs
  public/                 favicon, touch icons, social card
```

### Versions

[`starlight-versions`](https://github.com/HiDeoo/starlight-versions) is configured in `astro.config.mjs`: the content in
`src/content/docs/` is the current version (labelled "8.x (latest)") and `src/content/docs/v6/` is the archived
version `v6` (labelled "6.x"). The plugin adds the version selector to the header, a banner on archived pages and
version aware search. The slug is `v6` and not `6.x` because Astro slugifies the dot away.

When 9.x comes: copy `src/content/docs/` (without `v6/`) to `src/content/docs/v8/`, add a `src/content/versions/v8.json`
sidebar (copy `v6.json`), and add `{ slug: 'v8', label: '8.x' }` to the plugin's `versions` in `astro.config.mjs`.
`starlight-versions` can do the copy for you when you list the new slug before the folder exists. Do not edit an archived
tree except for corrections.

### Generated content

Some pages must never drift from the package, so `scripts/generate.mjs` writes them (and CI fails if the committed copy
is stale: `npm run generate:check`):

- **Library helper tables.** For each `src/Features/<Lib>/{Chart,Dataset}.php` the generator reads every public method,
  its signature, the first sentence of its docblock and the first line of its `Example:`, and writes them between the
  `<!-- generated:helpers -->` markers of `libraries/<lib>.md` (and of `v6/libraries/<lib>.md` for 6.x). The pinned CDN
  URL of each library is read from `LIBRARY_CDN` in `BaseChart.php`.
- **The Inertia helper.** `docs-snippets/render-chart.mjs`, the tested file, is inlined between the `generated:render-chart`
  markers of `integrations/inertia.md`.
- **Repository documents.** `CHANGELOG.md`, `SECURITY.md` and `UPGRADE.md` become the pages `project/changelog`,
  `project/security` and `upgrading/6x-to-8` (the 6.x changelog comes from the 6.x branch). Edit those files, not the pages.

If a new library has no page, the generator warns. Add the page (copy an existing one), then run `npm run generate`.

## LLM and agent friendliness

- `/llms.txt`: the index following [llmstxt.org](https://llmstxt.org), one link per page.
- `/llms-full.txt`: every 8.x page concatenated (without the changelog). `/llms-6.x.txt`: the same for 6.x.
- `/<page>.md`: the raw markdown of every page (for example `/guides/rendering.md`), with absolute links; every page links
  to it from its footer and from a `rel="alternate"` link.

They are Astro endpoints in `src/pages/` that read the content collection at build time, so they cannot drift either.

## Deploy

The output of `npm run build` is a static folder, `dist/`. Build with the real origin so canonical URLs and the sitemap are
right: `DOCS_SITE_URL=https://docs.example.com npm run build`.

| Host | Notes |
| --- | --- |
| **Netlify** | Build command `npm run build`, publish directory `docs/dist`, base directory `docs`. Set `DOCS_SITE_URL`. `404.html` is used automatically. |
| **Vercel** | Root directory `docs`, framework preset Astro, set `DOCS_SITE_URL`. |
| **Cloudflare Workers** | Root directory `docs`, build command `npm run build`, deploy command `npx wrangler deploy` (`npx wrangler preview` for non-production branches). `wrangler.jsonc` deploys `dist/` as static assets; without it, wrangler's auto configuration adds the Cloudflare adapter and the build fails on satteri's WebAssembly package. Set `DOCS_SITE_URL`. |
| **Cloudflare Pages** | Root directory `docs`, build command `npm run build`, output `dist`, set `NODE_VERSION` from `.nvmrc` and `DOCS_SITE_URL`. |
| **GitHub Pages** | Use a workflow with `actions/upload-pages-artifact` on `docs/dist`. For a project page (`https://user.github.io/repo/`) set `DOCS_BASE=/repo` and `DOCS_SITE_URL=https://user.github.io`. Pages serves `404.html`. |
| **Any static host** | Upload `dist/`. Directory URLs end with a slash (`trailingSlash: 'always'`); make sure `/path/` serves `/path/index.html`. |

"Last updated" dates come from git history: a deploy must clone with full history (`fetch-depth: 0`), otherwise the dates
are the build date.

## Moving this folder elsewhere

`docs/` is deliberately self contained:

1. Move the folder (or make it its own repository). It needs nothing from the Composer package to build, because the
   generated pages are committed.
2. To keep the generated pages in sync with the package, point `CHARTS_REPO_ROOT` (and optionally `CHARTS_6X_ROOT`) at
   checkouts of the package and run `npm run generate` before building, or let a scheduled job do it.
3. Change the "Edit this page" base (`editLink.baseUrl`) and the `repo` constant in `astro.config.mjs` and the sync of
   the `editUrl` in `scripts/generate.mjs` if the folder is no longer `docs/` of `ConsoleTVs/Charts` on `main`.
4. Move the `docs-build` and `docs-links-external` jobs of `.github/workflows/tests.yml` (and the `/docs` entry of
   `.github/dependabot.yml`), updating `working-directory` and the `docs/` paths. Remove `/docs` from `.gitattributes`
   in the package once it is gone.

## Link checks

- **Internal links** are validated at build time by
  [`starlight-links-validator`](https://github.com/HiDeoo/starlight-links-validator), including hashes; a broken one fails
  the build and the `docs-build` job (part of the required `ci-passed` check).
- **External links** are checked by the `docs-links-external` job with [lychee](https://lychee.cli.rs), configured in
  `lychee.toml` (retries, generous timeout, rate limited answers accepted, cache). It is **report only**: third party
  sites rate limit and change, and a flaky check must not block a merge. Read its log when it is red.
