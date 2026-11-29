---
title: View Transitions
description: Animate navigation between pages that contain charts with cross-document View Transitions - the CSS rule, browser support and how charts behave.
sidebar:
  order: 4
---

Cross-document View Transitions animate a normal navigation between two server rendered pages with one CSS rule. No
JavaScript framework, no Turbo, nothing to change in the charts: every page is a real document load, so every chart script
runs the way it does on any page.

## Turn it on

```css
@view-transition {
    navigation: auto;
}
```

Put it in your site stylesheet (or a `<style>` in the layout). Both the page you leave and the page you arrive at need the
rule. Browsers without support ignore it and simply navigate.

## Charts across the transition

- The chart of the new page is drawn after the new document loads, like on any page; the transition shows the old page,
  then the new one.
- Load the JavaScript library in each page's `<head>` so it is ready before the chart script. The package's end-to-end tests cover
  a two page demo with transitions enabled in Chromium, Firefox and WebKit.
- To animate a chart container between two pages, give it a `view-transition-name` (for example through the
  `<x-charts::chart style="view-transition-name: sales">` wrapper) on both pages.
- Respect users who prefer less motion:

```css
@media (prefers-reduced-motion: reduce) {
    @view-transition {
        navigation: none;
    }
}
```

## Compared with Turbo

Turbo replaces the body in JavaScript and needs charts to cope with that (see [Turbo](/integrations/turbo/)). View
Transitions keep the browser's own navigation, so there is nothing for the charts to cope with. Prefer them for new
projects.
