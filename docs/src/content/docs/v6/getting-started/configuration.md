---
title: Configuration
description: The config/charts.php file of Charts 6.x and its single setting, the default library used by make:chart.
sidebar:
  order: 3
---

Publish the file with `php artisan vendor:publish --tag=charts_config`; it is then at `config/charts.php`.

```php
<?php

return [
    'default_library' => 'Chartjs',
];
```

## `default_library`

The library `php artisan make:chart` uses when you do not name one. Accepted values (case insensitive): `C3`
(deprecated), `Chartjs`, `Echarts`, `Frappe`, `Fusioncharts`, `Highcharts`. An unknown value makes `make:chart` fail with
the list of available libraries. Rendering never reads it: the library is decided by the class your chart extends.
