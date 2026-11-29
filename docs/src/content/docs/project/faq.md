---
title: FAQ
description: Answers to common questions about the Charts package - library choice, loading JavaScript, licenses, versions, security and troubleshooting.
sidebar:
  order: 5
---

## My chart is empty

Check the browser console. The usual causes: the JavaScript library is not loaded before the chart script (see the
[library page](/libraries/overview/) for the tag), the container has no height (call `$chart->height(300)`; Chart.js and
ECharts need one), or the dataset type is not a type of the chosen library (`column` is Highcharts, `bar` is Chart.js).

## Does the package bundle the JavaScript libraries?

No. The page loads the library with a CDN tag or your bundler. The package only writes the code that calls it.

## Which library should I use?

See [Choosing a library](/libraries/overview/#which-one). Mind the licenses: Highcharts and FusionCharts are commercial,
ApexCharts is free only below USD 2M revenue, and Lightweight Charts requires TradingView attribution.

## Can I use a native option the helpers do not cover?

Yes. `options()` takes the whole option API of the library, on the chart and on a dataset. See [Options](/guides/options/).

## Can I add JavaScript callbacks?

Yes, with `rawObject()`, but the value is code: never put untrusted input in it. Read the
[security notes](/guides/raw-callbacks/).

## Does it work with Livewire, Inertia and Turbo?

Yes: [Livewire 4](/integrations/livewire/), [Inertia 3](/integrations/inertia/) and [Turbo](/integrations/turbo/). For page
transitions prefer [View Transitions](/integrations/view-transitions/).

## Where did version 7 go?

There is no version 7; see [Versions and support](/project/versions/#there-is-no-version-7).

## Where did C3 go?

C3 is no longer maintained upstream and was removed in 8.0. [Billboard.js](/libraries/billboard/) is its maintained
successor with the same style of API; the [upgrade guide](/upgrading/6x-to-8/#migrating-from-c3) has the migration table.
6.x still ships it (deprecated).

## I am on PHP 8.2 or Laravel 11

Stay on `^6.0`. See the [6.x documentation](/v6/).

## How do I report a vulnerability?

Privately, through GitHub. See the [security policy](/project/security/).

## How do I contribute?

See [Contributing](/project/contributing/).
