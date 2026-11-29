<?php

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Frappe;
use ConsoleTVs\Charts\Classes\Fusioncharts;
use ConsoleTVs\Charts\Classes\Highcharts;
use ConsoleTVs\Charts\Support\Raw;

// Regression tests for the bugs fixed in 8.0.0 (see UPGRADE.md): every test
// here failed on 6.x. Grouped in one file so the list of fixes stays easy to
// audit against the changelog.

describe('Frappe hideLine()', function () {
    it('writes lineOptions.hideLine and leaves hideDots alone', function () {
        $chart = (new Frappe\Chart)->hideLine(true);

        expect($chart->options['lineOptions'])->toBe(['hideLine' => true]);
    });
});

describe('Echarts export()', function () {
    it('shows the toolbox by default and hides it with false', function () {
        expect((new Echarts\Chart)->export()->options['toolbox']['show'])->toBeTrue()
            ->and((new Echarts\Chart)->export(false)->options['toolbox']['show'])->toBeFalse();
    });
});

describe('Chartjs dataset label()', function () {
    it('wins over the dataset name', function () {
        $dataset = (new Chartjs\Dataset('Users', 'line', [1]))->label('Active users');

        expect($dataset->format()['label'])->toBe('Active users');
    });

    it('falls back to the dataset name', function () {
        expect((new Chartjs\Dataset('Users', 'line', [1]))->format()['label'])->toBe('Users');
    });
});

describe('minimalist()', function () {
    it('means "true hides legend and axes" in every library, and defaults to true', function () {
        $hiddenLegend = [
            Chartjs\Chart::class => fn ($c) => $c->options['plugins']['legend']['display'],
            Echarts\Chart::class => fn ($c) => $c->options['legend']['show'],
            Highcharts\Chart::class => fn ($c) => $c->options['legend']['enabled'],
        ];

        foreach ($hiddenLegend as $class => $legend) {
            $default = (new $class)->minimalist();
            $explicit = (new $class)->minimalist(true);
            $shown = (new $class)->minimalist(false);

            expect($legend($default))->toBeFalse($class)
                ->and($default->options)->toBe($explicit->options)
                ->and($legend($shown))->toBeTrue($class);
        }
    });
});

describe('Fusioncharts', function () {
    it('escapes labels so they cannot close the script element', function () {
        $labels = (new Fusioncharts\Chart)->labels(['</script><b>'])->formatLabels();

        expect($labels)->toBe('[{"label":"\u003C\/script\u003E\u003Cb\u003E"}]');
    });

    it('formats pie values without a label when values outnumber labels', function () {
        $dataset = new Fusioncharts\Dataset('Share', 'pie2d', [10, 20]);

        expect($dataset->format(['a'])['data'][1]['label'])->toBeNull();
    });
});

describe('script() and container() as setters', function () {
    it('script() does not need datasets to set the view', function () {
        $chart = (new BaseChart)->script('my::script');

        expect($chart->script)->toBe('my::script');
    });

    it('stores an empty string instead of rendering', function () {
        $chart = new BaseChart;

        expect($chart->container(''))->toBe($chart)
            ->and($chart->container)->toBe('')
            ->and($chart->script(''))->toBe($chart)
            ->and($chart->script)->toBe('');
    });
});

describe('formatType()', function () {
    it('throws a clear exception without a type and without datasets', function () {
        (new BaseChart)->formatType();
    })->throws(LogicException::class, 'Cannot determine the chart type');
});

describe('options() plugins handling', function () {
    it('ignores a non string plugins value instead of crashing', function () {
        $chart = (new BaseChart)->options(['plugins' => ['labels' => ['display' => true]]]);

        expect($chart->options['plugins'])->toBe(['labels' => ['display' => true]]);
    });

    it('converts a Collection before looking at plugins', function () {
        $chart = (new BaseChart)->options(collect(['plugins' => '  function () {  }  ']));

        expect($chart->options['plugins'])->toBeInstanceOf(Raw::class);
    });

    it('leaves an existing Raw plugins value alone', function () {
        $raw = new Raw('function () {}');
        $chart = (new BaseChart)->options(['plugins' => $raw]);

        expect($chart->options['plugins'])->toBe($raw);
    });
});

describe('pure formatting', function () {
    it('formatDatasets() does not pad the datasets and is idempotent', function () {
        $chart = makeChart(Chartjs\Chart::class);

        $first = $chart->formatDatasets();

        expect($chart->datasets[1]->values)->toBe([3, 2])
            ->and($chart->formatDatasets())->toBe($first);
    });

    it('formatOptions() leaves the stored options alone in Echarts, Frappe and Highcharts', function () {
        foreach ([Echarts\Chart::class, Frappe\Chart::class, Highcharts\Chart::class] as $class) {
            $chart = makeChart($class);
            $before = $chart->options;

            $first = $chart->formatOptions();

            expect($chart->options)->toBe($before, $class)
                ->and($chart->formatOptions())->toBe($first, $class);
        }
    });
});

describe('height() and width()', function () {
    it('accept CSS sizes and still escape them', function () {
        $chart = (new BaseChart)->height('100%')->width('50vh');

        expect($chart->formatContainerOptions('css'))->toBe(" style='height: 100% !important;width: 50vh !important;' ");

        $chart->height('"><script>');

        expect($chart->formatContainerOptions('html'))->not->toContain('<script>');
    });
});
