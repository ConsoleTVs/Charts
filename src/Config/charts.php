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

    /*
    |--------------------------------------------------------------------------
    | Livewire integration.
    |--------------------------------------------------------------------------
    |
    | `inject`: when Livewire is installed, add the `charts::livewire` hook
    | script before `</body>` of every full-page HTML response that contains a
    | Livewire component (the way Livewire injects its own assets). The hook
    | runs the script of a chart that a later Livewire response inserts, even
    | when the page had no chart on first load. Set it to false to include the
    | view yourself (`@include('charts::livewire')`) or when you do not need it.
    |
    */
    'livewire' => [
        'inject' => true,
    ],
];
