<?php

use ConsoleTVs\Charts\Classes\C3;
use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Fusioncharts;

/*
|--------------------------------------------------------------------------
| Script escaping
|--------------------------------------------------------------------------
|
| Every PHP value printed inside a <script> must be JSON encoded with the
| HEX flags so that it can neither leave its JS string nor close the tag.
| A rendered script therefore contains exactly one closing script tag.
|
*/

const HOSTILE = '"; alert(1); </script><script>alert(2)</script>';

it('encodes the api_url as a safe JS string literal', function () {
    $html = makeChart(C3\Chart::class)->load(HOSTILE)->script()->render();
    $flags = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES;

    expect($html)->toContain('let '.TEST_CHART_ID.'_api_url = '.json_encode(HOSTILE, $flags).';')
        ->and($html)->not->toContain('<script>alert(2)')
        ->and(substr_count($html, '</script>'))->toBe(1);
});

it('encodes the chartjs type as a safe JS string literal', function () {
    $html = makeChart(Chartjs\Chart::class)->type(HOSTILE)->script()->render();

    expect($html)->toContain('type: "'.chr(92).'u0022; alert(1); '.chr(92).'u003C/script'.chr(92).'u003E')
        ->and($html)->not->toContain('<script>alert(2)')
        ->and(substr_count($html, '</script>'))->toBe(1);
});

it('quotes the fusioncharts type', function () {
    $html = makeChart(Fusioncharts\Chart::class)->type('column2d')->script()->render();

    expect($html)->toContain('let '.TEST_CHART_ID.'_type = "column2d";');
});

it('encodes the fusioncharts type safely', function () {
    $html = makeChart(Fusioncharts\Chart::class)->type(HOSTILE)->script()->render();

    expect($html)->not->toContain('<script>alert(2)')
        ->and(substr_count($html, '</script>'))->toBe(1);
});

it('encodes the echarts theme safely', function () {
    $chart = makeChart(Echarts\Chart::class);
    $chart->theme = HOSTILE;
    $html = $chart->script()->render();

    expect($html)->not->toContain('<script>alert(2)')
        ->and(substr_count($html, '</script>'))->toBe(1);
});

it('escapes script attributes in the rendered tag', function () {
    $chart = makeChart(C3\Chart::class)->setScriptAttribute('nonce', '"><b>');

    expect($chart->script()->render())->toContain('<script  type="text/javascript" nonce="&quot;&gt;&lt;b&gt;">');
});

it('keeps hostile labels from closing the script', function () {
    $html = makeChart(Chartjs\Chart::class)
        ->labels(['</script><script>alert(3)</script>', '<!--'])
        ->script()
        ->render();

    expect($html)->not->toContain('<script>alert(3)')
        ->and($html)->not->toContain('<!--')
        ->and(substr_count($html, '</script>'))->toBe(1);
});
