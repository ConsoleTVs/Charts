<?php

/*
|--------------------------------------------------------------------------
| Script loading and API refresh
|--------------------------------------------------------------------------
|
| Asserts the bootstrap emitted by charts::init (immediate render when the
| window load event already fired, Turbo / Livewire / Turbolinks events,
| declarations that survive the script being executed twice) and the label
| aware refresh code of each library.
|
*/

foreach (chartLibraries() as $library => [$class, $view]) {
    it("bootstraps the {$library} script safely after load and on re-execution", function () use ($class) {
        $html = makeChart($class)->load('/api')->script()->render();
        $id = TEST_CHART_ID;

        expect($html)
            ->toContain('if (document.readyState === "complete") {'."\n    {$id}_load();")
            ->toContain('window.addEventListener("load", '.$id.'_load);')
            ->toContain('document.addEventListener("turbolinks:load", '.$id.'_load);')
            ->toContain('document.addEventListener("turbo:load", '.$id.'_load);')
            ->toContain('document.addEventListener("livewire:navigated", '.$id.'_load);')
            ->toContain("var {$id}_rendered = window.{$id}_rendered || false;")
            ->toContain("var {$id}_api_url = ")
            ->toContain("var {$id}_load = ")
            ->toContain("var {$id}_refresh = ")
            ->not->toMatch('/^\s*let '.$id.'_(rendered|api_url|load|refresh)\b/m');
    });

    it("routes the {$library} refresh through the payload unpacker", function () use ($class) {
        $html = makeChart($class)->load('/api')->script()->render();

        expect($html)->toContain(TEST_CHART_ID.'_unpack(data)');
    });
}

it('updates labels on refresh', function (string $library, string $needle) {
    $html = makeChart(chartLibraries()[$library][0])->load('/api')->script()->render();

    expect($html)->toContain($needle);
})->with([
    ['Chartjs', TEST_CHART_ID.'.data.labels = payload.labels;'],
    ['Echarts', 'option.xAxis = {data: payload.labels};'],
    ['Frappe', 'labels: payload.labels || '],
    ['Fusioncharts', 'chartData.categories = [{category: payload.labels}];'],
    ['Highcharts', TEST_CHART_ID.'.xAxis[0].setCategories(payload.labels, false);'],
]);

it('does not update labels on C3 refresh (unsupported, deprecated library)', function () {
    $html = makeChart(chartLibraries()['C3'][0])->load('/api')->script()->render();

    expect($html)->toContain(TEST_CHART_ID.'.load('.TEST_CHART_ID.'_unpack(data).datasets);')
        ->not->toContain('categories');
});

it('marks an API chart as rendered before fetching, so load + turbo:load cannot fetch and draw it twice', function () {
    $html = makeChart(chartLibraries()['Chartjs'][0])->load('/api')->script()->render();

    expect(strpos($html, TEST_CHART_ID.'_rendered = true;'))
        ->toBeLessThan(strpos($html, 'fetch('.TEST_CHART_ID.'_api_url)'));
});
