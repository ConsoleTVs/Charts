// Generates the parts of the documentation that must never drift from the package:
//
//  1. Helper tables of the library pages. For every `src/Features/<Lib>/{Chart,Dataset}.php` the public method
//     signature, the first sentence of its docblock and the first line of its `Example:` are written between the
//     `<!-- generated:helpers -->` and `<!-- /generated:helpers -->` markers of `libraries/<lib>.md`.
//  2. The `render-chart.mjs` Inertia helper, between the `generated:render-chart` markers of
//     `integrations/inertia.md` (the tested file in `docs-snippets/`).
//  3. Copies of CHANGELOG.md, UPGRADE.md and SECURITY.md as pages, with links rewritten for the site.
//
// Sources: the repository root (default `..`, override with CHARTS_REPO_ROOT; the 8.x line) and, optionally, a
// checkout of the 6.x branch (CHARTS_6X_ROOT) for the 6.x pages. When a source is missing its outputs are skipped and
// the committed files stay as they are, so the folder still builds after it is moved out of the repository.
//
// Usage:  node scripts/generate.mjs           write the files
//         node scripts/generate.mjs --check   write nothing, exit 1 when a committed file is out of date (CI)
import { existsSync, mkdirSync, readdirSync, readFileSync, writeFileSync } from 'node:fs';
import { dirname, join, resolve } from 'node:path';
import { fileURLToPath } from 'node:url';

const docsRoot = resolve(dirname(fileURLToPath(import.meta.url)), '..');
const content = join(docsRoot, 'src/content/docs');
const check = process.argv.includes('--check');
const repo = 'https://github.com/ConsoleTVs/Charts';

const sources = [
  { version: 'latest', root: resolve(docsRoot, process.env.CHARTS_REPO_ROOT ?? '..'), dir: '', branch: 'main', urlPrefix: '' },
  process.env.CHARTS_6X_ROOT && {
    version: '6.x',
    root: resolve(process.env.CHARTS_6X_ROOT),
    dir: 'v6/',
    branch: '6.x',
    urlPrefix: '/v6',
  },
].filter(Boolean);

/** Files that differ from what the generator would write (only filled in `--check` mode). */
const drift = [];

/** Writes `text` to `file` unless it is unchanged; in check mode records the drift instead. */
function emit(file, text) {
  const current = existsSync(file) ? readFileSync(file, 'utf8') : null;
  if (current === text) return;
  if (check) {
    drift.push(file.replace(`${docsRoot}/`, ''));
    return;
  }
  mkdirSync(dirname(file), { recursive: true });
  writeFileSync(file, text);
  console.log(`generated ${file.replace(`${docsRoot}/`, '')}`);
}

// ---------------------------------------------------------------------------------------------------------------
// 1. Helper tables

/** Turns `[name()]` and `[\Fully\Qualified]` docblock links into inline code and joins a wrapped paragraph. */
function plain(text) {
  return text
    .replace(/\[([^\]]+)\]/g, (_, name) => `\`${name.replace(/^\\/, '')}\``)
    .replace(/\s+/g, ' ')
    .trim();
}

/** First sentence of a paragraph, ending at the first full stop followed by a space or the end. */
function firstSentence(text) {
  const match = text.match(/^(.*?\.)(?:\s|$)/s);
  return match ? match[1] : text;
}

/** Parses the public methods (with a docblock) of one PHP trait file. */
function parseHelpers(file) {
  const php = readFileSync(file, 'utf8');
  const helpers = [];
  const pattern = /\/\*\*((?:(?!\*\/).)*?)\*\/\s*public function (\w+)\((.*?)\)(?:\s*:\s*[\w\\|?]+)?\s*\{/gs;
  for (const [, doc, name, params] of php.matchAll(pattern)) {
    const lines = doc.split('\n').map((line) => line.replace(/^\s*\* ?/, ''));
    const body = [];
    const example = [];
    let section = body;
    for (const line of lines) {
      if (/^Example:\s*$/.test(line)) section = example;
      else if (/^@\w+/.test(line)) section = [];
      else section.push(line);
    }
    const summary = firstSentence(plain(body.join('\n').split(/\n\s*\n/)[0] ?? ''));
    // The first example line that calls the method itself, else the first non empty line.
    const exampleLines = example
      .map((line) => line.replace(/^ {4}/, '').replace(/\s+\/\/.*$/, '').trim())
      .filter((line) => line !== '');
    const firstExample = exampleLines.find((line) => line.includes(`${name}(`)) ?? exampleLines[0];
    helpers.push({
      name,
      signature: `${name}(${params.replace(/\s+/g, ' ').trim()})`,
      summary,
      example: firstExample ?? '',
    });
  }
  return helpers;
}

/** Markdown table for a list of helpers; `receiver` is the variable used to print the example heading. */
function table(helpers) {
  const cell = (text) => text.replace(/\|/g, '\\|');
  const rows = helpers.map(
    (h) => `| \`${cell(h.signature)}\` | ${cell(h.summary)} | ${h.example ? `\`${cell(h.example)}\`` : ''} |`,
  );
  return ['| Method | What it does | Example |', '| --- | --- | --- |', ...rows].join('\n');
}

/** Builds the generated block of one library page. */
function helpersBlock(root, folder, withCdn) {
  const parts = [];
  const chartFile = join(root, 'src/Features', folder, 'Chart.php');
  const datasetFile = join(root, 'src/Features', folder, 'Dataset.php');
  const chart = existsSync(chartFile) ? parseHelpers(chartFile) : [];
  const dataset = existsSync(datasetFile) ? parseHelpers(datasetFile) : [];
  if (chart.length) parts.push('### Chart helpers', '', table(chart));
  if (dataset.length) parts.push('', '### Dataset helpers', '', table(dataset));
  if (!chart.length && !dataset.length) parts.push('This library has no fluent helpers; use `options()`.');
  if (withCdn) {
    const base = readFileSync(join(root, 'src/Classes/BaseChart.php'), 'utf8');
    const cdn = base.match(new RegExp(`'${folder.toLowerCase()}'\\s*=>\\s*'([^']+)'`))?.[1];
    if (cdn) parts.push('', `The script URL that \`toArray()['cdn']\` reports for this library: \`${cdn}\`.`);
  }
  return parts.join('\n');
}

const replaceBlock = (text, name, block) =>
  text.replace(
    new RegExp(`(<!-- generated:${name} -->)[\\s\\S]*?(<!-- /generated:${name} -->)`),
    (_, open, close) => `${open}\n\n${block}\n\n${close}`,
  );

for (const source of sources) {
  const featuresDir = join(source.root, 'src/Features');
  if (!existsSync(featuresDir)) continue;
  const folders = readdirSync(featuresDir, { withFileTypes: true }).filter((e) => e.isDirectory()).map((e) => e.name);
  for (const folder of folders) {
    const page = join(content, `${source.dir}libraries/${folder.toLowerCase()}.md`);
    if (!existsSync(page)) {
      console.warn(`warning: no documentation page for library ${folder} (${page.replace(`${docsRoot}/`, '')})`);
      continue;
    }
    const text = readFileSync(page, 'utf8');
    emit(page, replaceBlock(text, 'helpers', helpersBlock(source.root, folder, source.version === 'latest')));
  }
}

// ---------------------------------------------------------------------------------------------------------------
// 2. Inertia helper

const snippet = resolve(docsRoot, process.env.CHARTS_REPO_ROOT ?? '..', 'docs-snippets/render-chart.mjs');
const inertiaPage = join(content, 'integrations/inertia.md');
if (existsSync(snippet) && existsSync(inertiaPage)) {
  const code = readFileSync(snippet, 'utf8').trimEnd();
  emit(
    inertiaPage,
    replaceBlock(readFileSync(inertiaPage, 'utf8'), 'render-chart', `\`\`\`js title="render-chart.mjs"\n${code}\n\`\`\``),
  );
}

// ---------------------------------------------------------------------------------------------------------------
// 3. Repository documents as pages

/** Sentinel pages the repository documents link to, mapped to their URL on the site. */
const pageLinks = {
  'UPGRADE.md': '/upgrading/6x-to-8/',
  'CHANGELOG.md': '/project/changelog/',
  'SECURITY.md': '/project/security/',
  'README.md': '/',
  'docs-snippets/README.md': '/integrations/inertia/',
};

/** Rewrites relative links of a repository document: known documents to site pages, the rest to GitHub. */
function rewriteLinks(markdown, source) {
  return markdown.replace(/\]\(((?!https?:|mailto:|#|\/)[^)\s]+?)(#[^)\s]*)?\)/g, (_, target, hash = '') => {
    if (source.version === 'latest' && pageLinks[target]) return `](${pageLinks[target]}${hash})`;
    if (source.version === '6.x' && pageLinks[target] && target !== 'UPGRADE.md') {
      return `](${source.urlPrefix}${pageLinks[target]}${hash})`;
    }
    return `](${repo}/blob/${source.branch}/${target}${hash})`;
  });
}

const documents = [
  {
    file: 'CHANGELOG.md',
    out: 'project/changelog.md',
    title: 'Changelog',
    description: 'Every release of the Charts package, newest first, with what was added, changed, fixed and removed.',
    order: 4,
  },
  {
    file: 'SECURITY.md',
    out: 'project/security.md',
    title: 'Security policy',
    description: 'Which versions receive security fixes and how to report a vulnerability in the Charts package.',
    order: 3,
    only: 'latest', // the 6.x page points here: the policy is one for both lines and lives on main
  },
  {
    file: 'UPGRADE.md',
    out: 'upgrading/6x-to-8.md',
    title: 'Upgrading from 6.x to 8.0',
    description: 'Every breaking change between 6.x and 8.0 with the change you need to make: requirements, removed C3, typing, library majors.',
    order: 1,
    only: 'latest',
  },
];

for (const source of sources) {
  for (const doc of documents) {
    if (doc.only && doc.only !== source.version) continue;
    const from = join(source.root, doc.file);
    if (!existsSync(from)) continue;
    const markdown = readFileSync(from, 'utf8')
      .replace(/^# .*\n+/, '')
      .replace(/:white_check_mark:/g, 'Yes')
      .replace(/:x:/g, 'No');
    const front = [
      '---',
      `title: ${JSON.stringify(doc.title)}`,
      `description: ${JSON.stringify(doc.description)}`,
      `editUrl: ${repo}/edit/${source.branch}/${doc.file}`,
      'sidebar:',
      `  order: ${doc.order}`,
      '---',
      '',
      `<!-- Generated from ${doc.file} (${source.branch} branch) by scripts/generate.mjs. Edit that file, not this one. -->`,
      '',
    ].join('\n');
    emit(join(content, `${source.dir}${doc.out}`), `${front}${rewriteLinks(markdown, source).trimEnd()}\n`);
  }
}

if (check && drift.length > 0) {
  console.error(`Generated files are out of date, run \`npm run generate\` in docs/ and commit:\n  ${drift.join('\n  ')}`);
  process.exit(1);
}
