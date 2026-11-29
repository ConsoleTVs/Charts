---
title: Using these docs with AI agents
description: Machine readable versions of this documentation - llms.txt, a full text file per version and a raw markdown file for every page.
sidebar:
  order: 7
---

Everything on this site is also available as plain text for language models and coding agents.

| Resource | What it is |
| --- | --- |
| [`/llms.txt`](/llms.txt) | The index of the 8.x docs following the [llms.txt](https://llmstxt.org) convention: a summary, then one link per page to its raw markdown. |
| [`/llms-full.txt`](/llms-full.txt) | Every 8.x page concatenated as markdown (without the changelog). Load this into a context window. |
| [`/llms-6.x.txt`](/llms-6.x.txt) | The same for the 6.x maintenance line. |
| `/<path>.md` | The raw markdown of one page, for example `/guides/rendering.md` for `/guides/rendering/`. Every page links to it from its footer (**View as Markdown**, **Copy page as Markdown**) and from a `rel="alternate"` link in the head. |
| `/sitemap-index.xml` | All pages, for crawlers. |

## Tips for agents

- Check the version first. 8.x needs PHP 8.3+ and Laravel 12 or 13 and uses `<x-charts::chart>`; 6.x needs PHP 8.2+, has
  no component, no `id()` and no live updates, and Chart.js uses the v2 option layout.
- The package does not bundle the JavaScript libraries. Generated pages always need the library tag on the page.
- The dataset type is the library's own name: `line`/`bar` (Chart.js), `column` (Highcharts), `candlestick` (Lightweight
  Charts).
- `rawObject()` values are code. Never build them from user input.
- Every public method in the PHP source has a docblock with an example; the library page of a library lists its helpers,
  generated from that source.
- The repository has an `AGENTS.md` for agents that **change** the package; it describes the architecture and the rules.
  Read it at [github.com/ConsoleTVs/Charts/blob/main/AGENTS.md](https://github.com/ConsoleTVs/Charts/blob/main/AGENTS.md).
