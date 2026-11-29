<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Default library used in charts.
    |--------------------------------------------------------------------------
    |
    | This value is used as the default chart library used when creating
    | any chart in the command line. Feel free to modify it or set it up
    | while creating the chart to ignore this value.
    |
    | Accepted values (case insensitive): Apexcharts, Billboard, Chartjs,
    | Echarts, Frappe, Fusioncharts, Highcharts, Lightweightcharts. An
    | unknown value makes `make:chart`
    | fail with the list of available libraries. Rendering never reads it.
    |
    */
    'default_library' => 'Chartjs',
];
