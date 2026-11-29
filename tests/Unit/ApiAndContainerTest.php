<?php

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Classes\C3;
use ConsoleTVs\Charts\Classes\Chartjs;

// Covers the API payloads (apiWithLabels() next to api()), the escaping of
// string container sizes and the Chart.js legendPosition() helper.

describe('apiWithLabels()', function () {
    it('wraps labels and the same datasets api() returns', function () {
        $chart = makeChart(Chartjs\Chart::class);

        expect($chart->apiWithLabels())
            ->toBe('{"labels":["Jan","Feb","Mar"],"datasets":'.$chart->api().'}')
            ->and(json_decode($chart->apiWithLabels(), true))->toHaveKeys(['labels', 'datasets']);
    });

    it('keeps the C3 data object under datasets', function () {
        $chart = makeChart(C3\Chart::class);

        expect(json_decode($chart->apiWithLabels(), true)['datasets'])->toHaveKey('columns');
    });
});

describe('formatContainerOptions() escaping', function () {
    it('keeps string sizes such as 50vh and 100% working', function () {
        $chart = new BaseChart;
        $chart->height = '50vh';
        $chart->width = '100%';

        expect($chart->formatContainerOptions('css'))->toBe(" style='height: 50vh !important;width: 100% !important;' ")
            ->and($chart->formatContainerOptions('js'))->toBe("height: '50vh', width: '100%', ")
            ->and($chart->formatContainerOptions('html'))->toBe(" height='50vh'  width='100%' ");
    });

    it('escapes hostile string sizes in every context', function () {
        $chart = new BaseChart;
        $chart->height = "1'><script>x</script>";
        $chart->width = "5';alert(1);//";

        $css = $chart->formatContainerOptions('css');
        $js = $chart->formatContainerOptions('js');
        $html = $chart->formatContainerOptions('html');

        expect($css)->not->toContain('<script>')->not->toContain('alert(1);')
            ->and($js)->not->toContain("'><")->not->toContain("';alert")->not->toContain('<script>')
            ->and($html)->not->toContain('<script>')->not->toContain("'><");
    });
});

it('sets the Chart.js legend position', function () {
    $chart = (new Chartjs\Chart)->legendPosition('bottom');

    expect($chart->options['legend']['position'])->toBe('bottom');
});
