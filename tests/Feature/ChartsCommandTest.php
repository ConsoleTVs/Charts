<?php

use Illuminate\Support\Facades\Artisan;

/*
|--------------------------------------------------------------------------
| make:chart
|--------------------------------------------------------------------------
|
| The generator writes into the Testbench skeleton (app/Charts), which is
| cleaned before and after every test.
|
*/

beforeEach(function () {
    $this->chartsPath = $this->app->basePath('app/Charts');
    File::deleteDirectory($this->chartsPath);
});

afterEach(function () {
    File::deleteDirectory($this->chartsPath);
});

it('generates a chart class in App\Charts using the default library', function () {
    $this->artisan('make:chart', ['name' => 'SampleChart'])
        ->expectsOutputToContain('[Charts] Creating chart...')
        ->expectsOutputToContain('[Charts] Chart created!')
        ->assertExitCode(0);

    $path = $this->chartsPath.'/SampleChart.php';

    expect(is_file($path))->toBeTrue();
    assertMatchesSnapshot(file_get_contents($path), 'command/default-library');
});

it('respects the library argument', function () {
    Artisan::call('make:chart', ['name' => 'SampleChart', 'library' => 'highcharts']);

    expect(file_get_contents($this->chartsPath.'/SampleChart.php'))
        ->toContain('use ConsoleTVs\Charts\Classes\Highcharts\Chart;')
        ->toContain('namespace App\Charts;')
        ->toContain('class SampleChart extends Chart');
});

it('respects the charts.default_library config', function () {
    config(['charts.default_library' => 'echarts']);

    Artisan::call('make:chart', ['name' => 'SampleChart']);

    expect(file_get_contents($this->chartsPath.'/SampleChart.php'))
        ->toContain('use ConsoleTVs\Charts\Classes\Echarts\Chart;');
});

it('prefers the library argument over the config', function () {
    config(['charts.default_library' => 'echarts']);

    Artisan::call('make:chart', ['name' => 'SampleChart', 'library' => 'frappe']);

    expect(file_get_contents($this->chartsPath.'/SampleChart.php'))
        ->toContain('use ConsoleTVs\Charts\Classes\Frappe\Chart;');
});

it('generates a class that can be instantiated', function () {
    Artisan::call('make:chart', ['name' => 'SampleChart', 'library' => 'chartjs']);

    require_once $this->chartsPath.'/SampleChart.php';

    expect(new App\Charts\SampleChart)->toBeInstanceOf(ConsoleTVs\Charts\Classes\Chartjs\Chart::class);
});
