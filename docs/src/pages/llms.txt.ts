// /llms.txt: the index of the docs for language models, following https://llmstxt.org.
// One link per page of the latest version (raw markdown), then the optional resources.
import type { APIRoute } from 'astro';
import { absoluteUrl, entriesOf, markdownPath } from '../lib/pages';

const SECTIONS: Record<string, string> = {
  'getting-started': 'Getting started',
  guides: 'Guides',
  libraries: 'Libraries',
  integrations: 'Integrations',
  reference: 'Reference',
  upgrading: 'Upgrading',
  project: 'Project',
};

export const GET: APIRoute = async ({ site }) => {
  const origin = site ?? new URL('https://charts.erik.cat');
  const entries = (await entriesOf('latest')).filter((entry) => entry.id !== 'index');
  const lines = [
    '# Charts for Laravel (consoletvs/charts)',
    '',
    '> Charts is a Laravel package that renders charts from PHP. Describe labels, datasets and options in a PHP class, print them in Blade with `<x-charts::chart>`, and the package writes the HTML and JavaScript for Chart.js, ECharts, Highcharts, ApexCharts, Billboard.js, Frappe Charts, FusionCharts or Lightweight Charts. It loads data over AJAX, updates live from Livewire and passes charts to Inertia. These docs describe 8.x (PHP 8.3+, Laravel 12 and 13); 6.x is the maintenance line. There is no version 7.',
    '',
    'Every page below is also available as raw markdown (the link target). The JavaScript libraries are not bundled: the host page loads them. Raw callbacks (`rawObject()`) are code: never put untrusted input in them.',
  ];
  for (const [group, title] of Object.entries(SECTIONS)) {
    const inGroup = entries.filter((entry) => entry.id.split('/')[0] === group);
    if (inGroup.length === 0) continue;
    lines.push('', `## ${title}`, '');
    for (const entry of inGroup) {
      const description = entry.data.description ? `: ${entry.data.description}` : '';
      lines.push(`- [${entry.data.title}](${absoluteUrl(origin, markdownPath(entry.id))})${description}`);
    }
  }
  lines.push(
    '',
    '## Optional',
    '',
    `- [Full 8.x documentation in one file](${absoluteUrl(origin, 'llms-full.txt')}): every page above concatenated, without the changelog`,
    `- [Documentation of 6.x in one file](${absoluteUrl(origin, 'llms-6.x.txt')}): the maintenance line (PHP 8.2+, Laravel 11 to 13, Chart.js with the v2 option layout, C3 deprecated)`,
    '- [Source repository](https://github.com/ConsoleTVs/Charts): the PHP source with a docblock and an example on every public method',
    '',
  );
  return new Response(lines.join('\n'), { headers: { 'Content-Type': 'text/plain; charset=utf-8' } });
};
