---
title: Turbo
description: How Charts behaves with Hotwire Turbo Drive and Turbolinks - when the chart script runs, what to load in the head, and why cross-document View Transitions are the better fit.
sidebar:
  order: 3
---

Charts keeps supporting Turbo and the older Turbolinks, but **we recommend [cross-document View Transitions](/integrations/view-transitions/)**
for animated navigation: they are a browser feature, need no JavaScript framework and no special handling by the charts.

## What the chart script does

Each chart script runs its loader when the document is complete and again on `turbolinks:load` and `turbo:load`. The
loader is idempotent: it creates the chart only when it does not exist yet, so a visit that fires several events draws it
once. Scripts that Turbo evaluates a second time (a cached page, a morph) do not fail with a redeclaration error, because
every top level declaration is a `var`.

## Tips

- **Load the charting library in the `<head>`** of your layout. Turbo keeps the scripts of the head between visits, so the
  library exists on every page.
- **Use `id()` for charts that you want to survive back navigation.** When a stable id is on the new page and its element
  is a different one than before (going back, a Turbo restoration visit), the script notices the new element and draws the
  chart into it again.
- For API charts, the data is fetched again on each visit. That is intended, and a good place to use `load()`.

## Livewire and Turbo together

Livewire's own `wire:navigate` is covered in [Livewire](/integrations/livewire/). Do not use both navigation systems on the
same links.
