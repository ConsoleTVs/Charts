<?php

use ConsoleTVs\Charts\Classes\Apexcharts;
use ConsoleTVs\Charts\Classes\Billboard;
use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Frappe;
use ConsoleTVs\Charts\Classes\Fusioncharts;
use ConsoleTVs\Charts\Classes\Highcharts;
use ConsoleTVs\Charts\Classes\Lightweightcharts;

/*
|--------------------------------------------------------------------------
| Library specific formatting
|--------------------------------------------------------------------------
|
| Documents the CURRENT output of format() / formatDatasets() /
| formatLabels() / formatOptions() of each library's Chart and Dataset
| classes. Some of the behaviours asserted here are known bugs and are
| flagged as such in the test names.
|
*/

it('wires every library chart to its dataset class and views', function () {
    $datasets = [
        'Apexcharts' => Apexcharts\Dataset::class,
        'Billboard' => Billboard\Dataset::class,
        'Lightweightcharts' => Lightweightcharts\Dataset::class,
        'Chartjs' => Chartjs\Dataset::class,
        'Echarts' => Echarts\Dataset::class,
        'Frappe' => Frappe\Dataset::class,
        'Fusioncharts' => Fusioncharts\Dataset::class,
        'Highcharts' => Highcharts\Dataset::class,
    ];

    foreach (chartLibraries() as $library => [$class]) {
        $chart = new $class;

        expect($chart->dataset('A', 'line', [1]))->toBeInstanceOf($datasets[$library]);
    }
});

describe('Chartjs', function () {
    it('starts with the Chart.js 4 default options', function () {
        expect((new Chartjs\Chart)->options)->toBe([
            'maintainAspectRatio' => false,
            'scales' => [
                'y' => ['beginAtZero' => true],
            ],
        ]);
    });

    it('starts datasets with a border width', function () {
        expect((new Chartjs\Dataset('Users', 'line', [1]))->options)->toBe(['borderWidth' => 2]);
    });

    it('formats a dataset with its options, data, label and type', function () {
        $dataset = (new Chartjs\Dataset('Users', 'line', [1, 2]))->options(['fill' => false]);

        expect($dataset->format())->toBe([
            'borderWidth' => 2,
            'fill' => false,
            'data' => [1, 2],
            'label' => 'Users',
            'type' => 'line',
        ]);
    });

    it('formats datasets padded to the number of labels', function () {
        expect(makeChart(Chartjs\Chart::class)->formatDatasets())->toBe(
            '[{"borderWidth":2,"data":[1,2,3],"label":"Users","type":"line"},'
            .'{"borderWidth":2,"data":[3,2,0],"label":"Orders","type":"bar"}]'
        );
    });

    it('formats options strictly as JSON', function () {
        expect((new Chartjs\Chart)->formatOptions(true))->toBe(
            '{"maintainAspectRatio":false,"scales":{"y":{"beginAtZero":true}}}'
        );
    });
});

describe('Echarts', function () {
    it('starts with legend, tooltip and axes shown and the default theme', function () {
        $chart = new Echarts\Chart;

        expect($chart->options)->toBe([
            'legend' => ['show' => true],
            'tooltip' => ['show' => true],
            'xAxis' => ['show' => true],
            'yAxis' => ['show' => true],
        ])->and($chart->theme)->toBe('default');
    });

    it('formats a dataset lowercasing the type', function () {
        $dataset = new Echarts\Dataset('Users', 'LINE', [1, 2]);

        expect($dataset->format())->toBe(['data' => [1, 2], 'name' => 'Users', 'type' => 'line']);
    });

    it('formats pie datasets as name/value pairs using the labels', function () {
        $dataset = new Echarts\Dataset('Share', 'pie', [10, 20]);

        expect($dataset->format(['a', 'b'])['data'])->toBe([
            ['name' => 'a', 'value' => 10],
            ['name' => 'b', 'value' => 20],
        ]);
    });

    it('does not fail when a pie dataset has more values than labels', function () {
        $dataset = new Echarts\Dataset('Share', 'pie', [10, 20]);

        expect($dataset->format(['a'])['data'])->toBe([
            ['name' => 'a', 'value' => 10],
            ['name' => null, 'value' => 20],
        ]);
    });

    it('adds the labels to the xAxis option without storing them in the chart', function () {
        $chart = makeChart(Echarts\Chart::class);

        $options = json_decode($chart->formatOptions(), true);

        expect($options['xAxis'])->toBe(['show' => true, 'data' => ['Jan', 'Feb', 'Mar']])
            ->and($chart->options['xAxis'])->toBe(['show' => true])
            ->and($chart->formatOptions())->toBe($chart->formatOptions());
    });
});

describe('Frappe', function () {
    it('starts with the bar space ratio option', function () {
        expect((new Frappe\Chart)->options)->toBe(['barOptions' => ['spaceRatio' => 0.75]]);
    });

    it('formats a dataset with values, name and chartType, without the color', function () {
        $dataset = (new Frappe\Dataset('Users', 'line', [1, 2]))->color('#f00');

        expect($dataset->format())->toBe([
            'values' => [1, 2],
            'name' => 'Users',
            'chartType' => 'line',
        ]);
    });

    it('lists the special dataset types', function () {
        expect((new Frappe\Chart)->special_datasets)->toBe(['pie', 'percentage']);
    });

    it('assigns default colors in order and builds the colors option', function () {
        $chart = makeChart(Frappe\Chart::class);

        $options = json_decode($chart->formatOptions(), true);

        expect($options['colors'])->toBe(['#E3342F', '#F6993F']);
    });

    it('moves a dataset color into the chart colors without touching the dataset options', function () {
        $chart = new Frappe\Chart;
        $chart->dataset('A', 'line', [1])->color('#123456');
        $chart->dataset('B', 'line', [1]);

        $options = json_decode($chart->formatOptions(), true);

        expect($options['colors'])->toBe(['#123456', '#E3342F'])
            ->and($chart->datasets[0]->options)->toBe(['color' => '#123456']);
    });

    it('is idempotent across formatOptions() calls', function () {
        $chart = new Frappe\Chart;
        $chart->dataset('A', 'line', [1])->color('#123456');

        $first = $chart->formatOptions();

        expect($chart->formatOptions())->toBe($first)
            ->and(json_decode($first, true)['colors'])->toBe(['#123456']);
    });

    it('wraps the default colors after the ninth dataset', function () {
        $chart = new Frappe\Chart;
        foreach (range(1, 11) as $i) {
            $chart->dataset("D{$i}", 'line', [1]);
        }

        $colors = json_decode($chart->formatOptions(), true)['colors'];

        expect($colors)->toHaveCount(11)
            ->and($colors[9])->toBe($chart->default_colors[0])
            ->and($colors[10])->toBe($chart->default_colors[1]);
    });
});

describe('Fusioncharts', function () {
    it('starts with the default chart options', function () {
        assertMatchesSnapshot(pretty((new Fusioncharts\Chart)->options), 'format/fusioncharts-default-options');
    });

    it('keeps pie2d and doughnut2d types and uses mscombi2d otherwise', function () {
        $chart = new Fusioncharts\Chart;

        expect($chart->keepType)->toBe(['pie2d', 'doughnut2d'])
            ->and($chart->comboType)->toBe('mscombi2d');
    });

    it('formats labels as a list of label objects', function () {
        expect((new Fusioncharts\Chart)->labels(['a', 'b'])->formatLabels())
            ->toBe('[{"label":"a"},{"label":"b"}]');
    });

    it('formats regular datasets as value objects', function () {
        $dataset = new Fusioncharts\Dataset('Users', 'LINE', [1, 2]);

        expect($dataset->format(['a', 'b']))->toBe([
            'data' => [['value' => 1], ['value' => 2]],
            'seriesName' => 'Users',
            'renderAs' => 'line',
        ]);
    });

    it('formats pie2d datasets with labels and padded undefined colors', function () {
        $dataset = new Fusioncharts\Dataset('Share', 'pie2d', [10, 20]);

        expect($dataset->format(['a', 'b'])['data'])->toBe([
            ['label' => 'a', 'value' => 10, 'color' => '#22292F'],
            ['label' => 'b', 'value' => 20, 'color' => '#22292F'],
        ]);
    });

    it('uses the given colors for pie2d datasets', function () {
        $dataset = (new Fusioncharts\Dataset('Share', 'doughnut2d', [10, 20]))->color(['#111', '#222']);

        expect(array_column($dataset->format(['a', 'b'])['data'], 'color'))->toBe(['#111', '#222']);
    });
});

describe('Highcharts', function () {
    it('starts without credits and without a title', function () {
        expect((new Highcharts\Chart)->options)->toBe([
            'credits' => ['enabled' => false],
            'title' => ['text' => null],
        ]);
    });

    it('formats a dataset lowercasing the type', function () {
        $dataset = new Highcharts\Dataset('Users', 'LINE', [1, 2]);

        expect($dataset->format())->toBe(['data' => [1, 2], 'name' => 'Users', 'type' => 'line']);
    });

    it('does not fail when a pie dataset has more values than labels', function () {
        $dataset = new Highcharts\Dataset('Share', 'pie', [10, 20]);

        expect(array_column($dataset->format(['a'])['data'], 'name'))->toBe(['a', null]);
    });

    it('formats pie datasets with name, y and padded undefined colors', function () {
        $dataset = new Highcharts\Dataset('Share', 'pie', [10, 20]);

        expect($dataset->format(['a', 'b'])['data'])->toBe([
            ['name' => 'a', 'y' => 10, 'color' => '#22292F'],
            ['name' => 'b', 'y' => 20, 'color' => '#22292F'],
        ]);
    });

    it('adds labels as xAxis categories only when there are labels', function () {
        $without = new Highcharts\Chart;
        $with = (new Highcharts\Chart)->labels(['a', 'b']);

        expect($without->formatOptions())->not->toContain('categories')
            ->and(json_decode($with->formatOptions(), true)['xAxis'])->toBe(['categories' => ['a', 'b']]);
    });
});

describe('Billboard', function () {
    it('starts with a category x axis', function () {
        expect((new Billboard\Chart)->options)->toBe(['axis' => ['x' => ['type' => 'category']]]);
    });

    it('formats a dataset as one column, lowercasing the type', function () {
        $dataset = new Billboard\Dataset('Users', 'BAR', [1, 2]);

        expect($dataset->format(['a', 'b']))->toBe(['columns' => [['Users', 1, 2]], 'type' => 'bar']);
    });

    it('keeps the dataset options next to the columns', function () {
        $dataset = (new Billboard\Dataset('Users', 'line', [1]))->color('#f00')->axis('y2');

        expect($dataset->format())->toBe(['color' => '#f00', 'axis' => 'y2', 'columns' => [['Users', 1]], 'type' => 'line']);
    });

    it('formats slice types as one column per label', function () {
        $dataset = new Billboard\Dataset('Share', 'donut', [10, 20]);

        expect($dataset->format(['a', 'b'])['columns'])->toBe([['a', 10], ['b', 20]]);
    });

    it('names a slice without a label after its position', function () {
        $dataset = new Billboard\Dataset('Share', 'pie', [10, 20]);

        expect(array_column($dataset->format(['a'])['columns'], 0))->toBe(['a', '#1']);
    });

    it('adds labels as x axis categories only when there are labels, without storing them', function () {
        $without = new Billboard\Chart;
        $with = (new Billboard\Chart)->labels(['a', 'b']);

        expect($without->formatOptions())->not->toContain('categories')
            ->and(json_decode($with->formatOptions(), true)['axis']['x'])->toBe(['type' => 'category', 'categories' => ['a', 'b']])
            ->and($with->options['axis']['x'])->toBe(['type' => 'category'])
            ->and($with->formatOptions())->toBe($with->formatOptions());
    });
});

describe('Apexcharts', function () {
    it('starts with a chart that fills its container', function () {
        expect((new Apexcharts\Chart)->options)->toBe(['chart' => ['height' => '100%', 'width' => '100%']]);
    });

    it('formats a dataset keeping the type as given', function () {
        $dataset = new Apexcharts\Dataset('Share', 'radialBar', ['a' => 1, 'b' => 2]);

        expect($dataset->format())->toBe(['data' => [1, 2], 'name' => 'Share', 'type' => 'radialBar']);
    });

    it('passes point objects through untouched', function () {
        $dataset = new Apexcharts\Dataset('Price', 'candlestick', [['x' => 'Jan', 'y' => [1, 2, 0, 1]]]);

        expect($dataset->format()['data'])->toBe([['x' => 'Jan', 'y' => [1, 2, 0, 1]]]);
    });

    it('defaults the chart type to line, whatever the series types are', function () {
        $chart = new Apexcharts\Chart;
        $type = fn () => json_decode($chart->formatOptions(), true)['chart']['type'];

        expect($type())->toBe('line');

        $chart->dataset('Users', 'column', [1]);

        expect($type())->toBe('line');
    });

    it('uses a circular first dataset type as the chart type', function () {
        $chart = new Apexcharts\Chart;
        $chart->dataset('Share', 'donut', [1, 2]);

        expect(json_decode($chart->formatOptions(), true)['chart']['type'])->toBe('donut');
    });

    it('prefers the explicit type and the type written in the options', function () {
        $chart = (new Apexcharts\Chart)->type('bar');
        $chart->dataset('Share', 'donut', [1, 2]);
        $options = (new Apexcharts\Chart)->options(['chart' => ['type' => 'area']]);

        expect(json_decode($chart->formatOptions(), true)['chart']['type'])->toBe('bar')
            ->and(json_decode($options->formatOptions(), true)['chart']['type'])->toBe('area');
    });

    it('adds the labels as xaxis categories, or as labels for circular types, without storing them', function () {
        $line = makeChart(Apexcharts\Chart::class);
        $donut = (new Apexcharts\Chart)->type('donut')->labels(['a', 'b']);

        expect(json_decode($line->formatOptions(), true)['xaxis'])->toBe(['categories' => ['Jan', 'Feb', 'Mar']])
            ->and(json_decode($donut->formatOptions(), true))->toHaveKey('labels', ['a', 'b'])->not->toHaveKey('xaxis')
            ->and($line->options)->not->toHaveKey('xaxis')
            ->and($line->formatOptions())->toBe($line->formatOptions());
    });
});

describe('Lightweightcharts', function () {
    it('starts autosized and with the TradingView attribution logo on', function () {
        expect((new Lightweightcharts\Chart)->options)->toBe([
            'autoSize' => true,
            'layout' => ['attributionLogo' => true],
        ]);
    });

    it('formats a number list as time and value points using the labels', function () {
        $dataset = new Lightweightcharts\Dataset('Close', 'LINE', [1.5, 2.5]);

        expect($dataset->format(['2025-01-02', '2025-01-03']))->toBe([
            'type' => 'line',
            'name' => 'Close',
            'options' => [],
            'data' => [
                ['time' => '2025-01-02', 'value' => 1.5],
                ['time' => '2025-01-03', 'value' => 2.5],
            ],
        ]);
    });

    it('formats lists of four numbers as OHLC points', function () {
        $dataset = new Lightweightcharts\Dataset('Price', 'candlestick', [[100, 104, 99, 101]]);

        expect($dataset->format([1735776000])['data'])->toBe([
            ['time' => 1735776000, 'open' => 100, 'high' => 104, 'low' => 99, 'close' => 101],
        ]);
    });

    it('rejects a list value that is not an OHLC quadruple', function () {
        $dataset = new Lightweightcharts\Dataset('Price', 'candlestick', [[100, 104]]);

        $dataset->format(['2025-01-02']);
    })->throws(ValueError::class);

    it('merges keyed values into the point and lets their own time win', function () {
        $dataset = new Lightweightcharts\Dataset('Volume', 'histogram', [
            ['value' => 5, 'color' => '#f00'],
            ['time' => '2025-02-01', 'value' => 6],
        ]);

        expect($dataset->format(['2025-01-02', '2025-01-03'])['data'])->toBe([
            ['time' => '2025-01-02', 'value' => 5, 'color' => '#f00'],
            ['time' => '2025-02-01', 'value' => 6],
        ]);
    });

    it('keeps a null value as a whitespace point and drops values without a label', function () {
        $dataset = new Lightweightcharts\Dataset('Close', 'line', [1, null, 3]);

        expect($dataset->format(['2025-01-02', '2025-01-03'])['data'])->toBe([
            ['time' => '2025-01-02', 'value' => 1],
            ['time' => '2025-01-03'],
        ]);
    });

    it('moves the pane option out of the series options', function () {
        $dataset = (new Lightweightcharts\Dataset('Volume', 'histogram', [1]))->color('#f00')->pane(1);
        $formatted = $dataset->format(['2025-01-02']);

        expect($formatted['options'])->toBe(['color' => '#f00'])
            ->and($formatted['pane'])->toBe(1);
    });

    it('does not add labels to the options', function () {
        expect(json_decode(makeChart(Lightweightcharts\Chart::class)->formatOptions(), true))->not->toHaveKey('xAxis')
            ->and(makeChart(Lightweightcharts\Chart::class)->formatOptions())->not->toContain('Jan');
    });
});
