<?php

use ConsoleTVs\Charts\Classes\Chartjs;
use ConsoleTVs\Charts\Classes\Echarts;
use ConsoleTVs\Charts\Classes\Fusioncharts;
use Illuminate\Contracts\Support\Arrayable;

// Covers the plain data side of BaseChart: id(), updatePayload(), toArray() and JsonSerializable, including the
// refusal of Raw JavaScript and the shape for every library.

it('sets a valid chart id and rejects anything that is not a JavaScript identifier', function (string $id) {
    expect(fn () => (new Chartjs\Chart)->id($id))->toThrow(InvalidArgumentException::class, 'Invalid chart id');
})->with(['', '1abc', 'my-chart', 'has space', 'a.b', 'quote"', "new\nline"]);

it('accepts identifiers made of letters, digits, underscores and dollars', function (string $id) {
    $chart = (new Chartjs\Chart)->id($id);

    expect($chart->id)->toBe($id);
})->with(['sales', 'Sales_2', '_x', '$chart', 'a$1']);

it('returns the labels and library formatted datasets as an update payload', function () {
    $payload = makeChart(Chartjs\Chart::class)->updatePayload();

    expect($payload['id'])->toBe(TEST_CHART_ID)
        ->and($payload['labels'])->toBe(['Jan', 'Feb', 'Mar'])
        ->and($payload['datasets'])->toHaveCount(2)
        ->and($payload['datasets'][0])->toMatchArray(['label' => 'Users', 'type' => 'line', 'data' => [1, 2, 3]])
        ->and($payload['datasets'][1]['data'])->toBe([3, 2, 0]);
});

it('keeps the library label shape in the update payload', function () {
    $chart = (new Fusioncharts\Chart)->labels(['Jan']);

    expect($chart->updatePayload()['labels'])->toBe([['label' => 'Jan']]);
});

it('describes the chart as plain data', function () {
    $chart = makeChart(Chartjs\Chart::class)->height(300);
    $data = $chart->toArray();

    expect($data)->toHaveKeys(['library', 'id', 'type', 'labels', 'datasets', 'options', 'height', 'width', 'cdn'])
        ->and($data['library'])->toBe('chartjs')
        ->and($data['id'])->toBe(TEST_CHART_ID)
        ->and($data['type'])->toBe('line')
        ->and($data['options']['maintainAspectRatio'])->toBeFalse()
        ->and($data['height'])->toBe(300)
        ->and($data['width'])->toBeNull()
        ->and($data['cdn'])->toContain('chart.js@4');
});

foreach (chartLibraries() as $library => [$class, $view]) {
    it("exports the {$library} chart with its library name, a CDN url and JSON safe data", function () use ($class, $view) {
        $data = makeChart($class)->toArray();

        expect($data['library'])->toBe($view)
            ->and($data['cdn'])->toStartWith('https://cdn.jsdelivr.net/npm/')
            ->and($data['datasets'])->toHaveCount(2)
            ->and(json_decode(json_encode($data), true))->toBe($data);
    });
}

it('resolves the computed options like the script does', function () {
    $chart = makeChart(Echarts\Chart::class);

    expect($chart->toArray()['options']['xAxis']['data'])->toBe(['Jan', 'Feb', 'Mar'])
        ->and($chart->options['xAxis'])->not->toHaveKey('data');
});

it('reports the library of an app class that extends a library chart', function () {
    $chart = new class extends Echarts\Chart {};

    expect($chart->toArray()['library'])->toBe('echarts');
});

it('uses an empty type when there is neither a type nor a dataset', function () {
    expect((new Chartjs\Chart)->load('/api')->toArray()['type'])->toBe('');
});

it('is Arrayable and JsonSerializable with the same structure', function () {
    $chart = makeChart(Chartjs\Chart::class);

    expect($chart)->toBeInstanceOf(Arrayable::class)->toBeInstanceOf(JsonSerializable::class)
        ->and(json_decode(json_encode($chart), true))->toBe(json_decode(json_encode($chart->toArray()), true))
        ->and($chart->jsonSerialize())->toBe($chart->toArray());
});

it('refuses raw JavaScript in the options and names its path', function () {
    $chart = makeChart(Chartjs\Chart::class);
    $chart->options(['plugins' => ['tooltip' => ['callbacks' => ['label' => $chart->rawObject('function () {}')]]]]);

    expect(fn () => $chart->toArray())->toThrow(LogicException::class, 'options.plugins.tooltip.callbacks.label')
        ->and(fn () => json_encode($chart))->toThrow(LogicException::class);
});

it('refuses raw JavaScript in a dataset in the update payload', function () {
    $chart = makeChart(Chartjs\Chart::class);
    $chart->datasets[0]->options(['backgroundColor' => $chart->rawObject('gradient()')]);

    expect(fn () => $chart->updatePayload())->toThrow(LogicException::class, 'datasets.0.backgroundColor');
});

it('does not change the chart when exporting it', function () {
    $chart = makeChart(Chartjs\Chart::class);
    $before = $chart->formatDatasets();
    $chart->toArray();

    expect($chart->formatDatasets())->toBe($before)->and($chart->datasets[1]->values)->toBe([3, 2]);
});
