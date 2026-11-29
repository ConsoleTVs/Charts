---
title: Configuration
description: The config/charts.php file of Charts 8.x - the default library for make:chart and the Livewire hook injection switch.
sidebar:
  order: 3
---

Publish the file once with `php artisan vendor:publish --tag=charts_config`; it is then at `config/charts.php`. Without
publishing, the package defaults apply.

```php
<?php

return [
    'default_library' => 'Chartjs',

    'livewire' => [
        'inject' => true,
    ],
];
```

## `default_library`

The library `php artisan make:chart` uses when you do not name one. Accepted values (case insensitive):
`Apexcharts`, `Billboard`, `Chartjs`, `Echarts`, `Frappe`, `Fusioncharts`, `Highcharts`, `Lightweightcharts`. An
unknown value makes `make:chart` fail with the list of available libraries. Rendering never reads this setting: the
library is decided by the class your chart extends.

## `livewire.inject`

When Livewire is installed, Charts adds a small hook script before `</body>` of every full-page response that contains a
Livewire component, so a chart that only arrives in a later Livewire response still runs its script. Set it to `false`
to include the hook yourself with `@include('charts::livewire')`. Details in [Livewire](/integrations/livewire/).

## Environment

There are no environment variables. Everything else (labels, datasets, options, height, loader) is set per chart in
PHP; see [Creating charts](/guides/creating-charts/).
