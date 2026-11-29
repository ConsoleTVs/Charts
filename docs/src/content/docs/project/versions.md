---
title: Versions and support
description: Which Charts versions exist, which are supported and how long, the PHP and Laravel requirements of each, and why there is no version 7.
sidebar:
  order: 1
---

## Supported versions

| Line | Status | PHP | Laravel | Libraries | Documentation |
| --- | --- | --- | --- | --- | --- |
| **8.x** (`main`) | Current: new features and fixes | 8.3 or newer | 12, 13 | ApexCharts 8, Billboard.js 4, Chart.js 4, ECharts 6, Frappe Charts 2, FusionCharts 4, Highcharts 13, Lightweight Charts 5 | [This site](/getting-started/introduction/) |
| **6.x** (branch `6.x`) | Maintenance: security and bug fixes only | 8.2 or newer | 11, 12, 13 | C3 (deprecated), Chart.js (v2 option layout), ECharts, Frappe Charts, FusionCharts, Highcharts | [6.x docs](/v6/) |
| 6.9.0 and older | Not supported | | | | |

Pick the version in the selector at the top of every page. Applications that still run PHP 8.2 or Laravel 11 stay on
`^6.0`, which keeps working there; everything else should use `^8.0`. Security reports and the exact table of supported
versions are on the [security page](/project/security/).

## There is no version 7

The number 7 is skipped on purpose. An older release numbered 7, built around "Chartisan", was withdrawn in 2022 after a
trademark notice; the maintainer's explanation is in
[issue #1](https://github.com/ConsoleTVs/Charts/issues/1#issuecomment-1208550258). Because that old release still has
`^7` constraints in the wild, the package goes from `6.x` straight to `8.0`, so that no Composer constraint can resolve to
the wrong code. Go from `^6.0` to `^8.0` as the [upgrade guide](/upgrading/6x-to-8/) describes.

## Branches and releases

- `main` is the 8.x development line. `6.x` is the maintenance branch of the previous major; pull requests for it target
  `6.x`, not `main`. Both run the full test suite.
- The package follows [Semantic Versioning](https://semver.org/). Public methods, public properties, default options, the
  rendered HTML and JavaScript, the JavaScript global names and the view names are API. A break needs the next major.
- Every release is listed in the [changelog](/project/changelog/).

## Documentation versions

This site has one tree per supported line. 8.x is the default; the selector in the header switches to 6.x and keeps you on
the same page when it exists there. The raw markdown of every page, and one file per version for agents, are listed in
[Using these docs with AI agents](/project/ai-agents/).
