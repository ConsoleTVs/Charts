> **Warning**
> If you're wondering what happened to the v7 version please read this: https://github.com/ConsoleTVs/Charts/issues/1#issuecomment-1208550258

## What is charts?

Charts is a PHP (Laravel) library to handle all the charts in your application. It supports multiple
charting libraries and they allow to be loaded over AJAX with a nice loading animation.

It uses a simple API to create all the JS logic for you. You just need to write a few PHP lines :)

## Documentation

The [documentation for laravel-charts v6](https://charts.erik.cat) can be found here, by pressing the image below.

<p align="center"><a href="https://charts.erik.cat"><img height="250" src="https://i.imgur.com/F0PDyYE.png"></a></p>

## Blade, Livewire and Inertia

```blade
<x-charts::chart :chart="$chart" class="rounded border p-4" />
```

Livewire: give the chart a stable `->id('sales')` and push new data with
`$this->dispatch('charts:update', ...$chart->updatePayload())`. Inertia: pass the chart as a prop (it is `Arrayable`)
and draw it with the React, Vue or Svelte snippets in [docs-snippets](docs-snippets/README.md). Details are in the
"Blade component, Livewire and Inertia" section of [UPGRADE.md](UPGRADE.md).

## Example screenshot

A sample screenshot of a chartjs chart created using Charts.

<p align="center"><img src="https://image.prntscr.com/image/FDJCr7ywShKMUlFitEc_Ww.png"></p>

## License
[![FOSSA Status](https://app.fossa.io/api/projects/git%2Bgithub.com%2FConsoleTVs%2FCharts.svg?type=large)](https://app.fossa.io/projects/git%2Bgithub.com%2FConsoleTVs%2FCharts?ref=badge_large)
