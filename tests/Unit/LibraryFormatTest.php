<?php

use ConsoleTVs\Charts\Classes\C3;
use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Frappe;
use ConsoleTVs\Charts\Classes\Fusioncharts;
use ConsoleTVs\Charts\Classes\Highcharts;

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
        'C3' => C3\Dataset::class,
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

describe('C3', function () {
    it('formats a dataset as a column array', function () {
        $dataset = new C3\Dataset('Users', 'line', [1, 2]);

        expect($dataset->format())->toBe(['Users', 1, 2]);
    });

    it('formats datasets as columns, a main type and a type per dataset', function () {
        expect(makeChart(C3\Chart::class)->formatDatasets())->toBe(
            '{"columns":[["Users",1,2,3],["Orders",3,2,0]],"type":"line","types":{"Users":"line","Orders":"bar"}}'
        );
    });

    it('has no default options and encodes labels as JSON', function () {
        $chart = new C3\Chart;

        expect($chart->options)->toBe([])
            ->and($chart->labels(['a'])->formatLabels())->toBe('["a"]');
    });

    it('formats an empty data object when there are no datasets', function () {
        expect((new C3\Chart)->formatDatasets())->toBe('{"columns":[],"type":null,"types":[]}');
    });

    it('keeps Raw values in the datasets unquoted', function () {
        $chart = new C3\Chart;
        $chart->labels(['a']);
        $chart->dataset('Users', 'line', [$chart->rawObject('fn()')]);

        expect($chart->formatDatasets())->toBe('{"columns":[["Users",fn()]],"type":"line","types":{"Users":"line"}}');
    });
});

describe('Chartjs', function () {
    it('starts with the Chart.js v2 default options (existing: v2 schema)', function () {
        expect((new Chartjs\Chart)->options)->toBe([
            'maintainAspectRatio' => false,
            'scales' => [
                'xAxes' => [],
                'yAxes' => [['ticks' => ['beginAtZero' => true]]],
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
            '{"maintainAspectRatio":false,"scales":{"xAxes":[],"yAxes":[{"ticks":{"beginAtZero":true}}]}}'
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

    it('adds the labels to the xAxis option as a side effect of formatOptions()', function () {
        $chart = makeChart(Echarts\Chart::class);

        $options = json_decode($chart->formatOptions(), true);

        expect($options['xAxis'])->toBe(['show' => true, 'data' => ['Jan', 'Feb', 'Mar']])
            ->and($chart->options['xAxis']['data'])->toBe(['Jan', 'Feb', 'Mar']);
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
