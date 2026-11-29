// Remark plugin: prefixes root relative markdown links (`/guides/rendering/`) with the configured `base`.
//
// Content is written with root relative links so it reads the same on every version. Astro does not rewrite them,
// so without this plugin a site served below a sub path (DOCS_BASE=/charts) would link to the wrong URLs.
// Absolute URLs, protocol relative URLs, anchors and links already carrying the base are left alone.

/** Walks an mdast tree and calls `visit` for every node of the given type. */
function walk(node, type, visit) {
  if (node.type === type) visit(node);
  for (const child of node.children ?? []) walk(child, type, visit);
}

/**
 * @param {{ base?: string }} options `base` as normalised by astro.config.mjs (`/` or `/prefix`).
 * @returns {(tree: object) => void} The transformer.
 */
export default function remarkBaseLinks({ base = '/' } = {}) {
  const prefix = base === '/' ? '' : base;
  return (tree) => {
    if (!prefix) return;
    walk(tree, 'link', (node) => {
      const url = node.url;
      if (url.startsWith('/') && !url.startsWith('//') && url !== prefix && !url.startsWith(`${prefix}/`)) {
        node.url = `${prefix}${url}`;
      }
    });
  };
}
