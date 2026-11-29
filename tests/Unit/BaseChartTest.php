<?php

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Support\Json;
use ConsoleTVs\Charts\Support\Raw;

// Covers BaseChart: id generation, the fluent setters, option and plugin merging,
// the format*() methods, jsonEncodeForScript() and the escaping flags.

it('generates a 25 letter lowercase id', function () {
    expect((new BaseChart)->id)->toMatch('/^[a-z]{25}$/');
});

it('generates a different id for each instance', function () {
    expect((new BaseChart)->id)->not->toBe((new BaseChart)->id);
});

it('has the documented defaults', function () {
    $chart = new BaseChart;

    expect($chart->datasets)->toBe([])
        ->and($chart->labels)->toBe([])
        ->and($chart->options)->toBe([])
        ->and($chart->plugins)->toBe([])
        ->and($chart->pluginsViews)->toBe([])
        ->and($chart->container)->toBe('')
        ->and($chart->script)->toBe('')
        ->and($chart->type)->toBe('')
        ->and($chart->api_url)->toBe('')
        ->and($chart->loader)->toBeTrue()
        ->and($chart->loaderColor)->toBe('#22292F')
        ->and($chart->height)->toBe(400)
        ->and($chart->width)->toBeNull()
        ->and($chart->scriptAttributes)->toBe(['type' => 'text/javascript']);
});

describe('dataset()', function () {
    it('creates a DatasetClass, stores it and returns it', function () {
        $chart = new BaseChart;

        $dataset = $chart->dataset('Users', 'line', [1, 2, 3]);

        expect($dataset)->toBeInstanceOf(DatasetClass::class)
            ->and($dataset->name)->toBe('Users')
            ->and($dataset->type)->toBe('line')
            ->and($dataset->values)->toBe([1, 2, 3])
            ->and($chart->datasets)->toBe([$dataset]);
    });

    it('converts Collections to arrays', function () {
        $dataset = (new BaseChart)->dataset('Users', 'line', collect([1, 2, 3]));

        expect($dataset->values)->toBe([1, 2, 3]);
    });

    it('appends datasets in call order', function () {
        $chart = new BaseChart;
        $chart->dataset('A', 'line', [1]);
        $chart->dataset('B', 'bar', [2]);

        expect(array_map(fn ($d) => $d->name, $chart->datasets))->toBe(['A', 'B']);
    });
});

describe('labels()', function () {
    it('sets labels and is fluent', function () {
        $chart = new BaseChart;

        expect($chart->labels(['a', 'b']))->toBe($chart)
            ->and($chart->labels)->toBe(['a', 'b']);
    });

    it('accepts Collections', function () {
        expect((new BaseChart)->labels(collect(['a', 'b']))->labels)->toBe(['a', 'b']);
    });

    it('overwrites previous labels', function () {
        expect((new BaseChart)->labels(['a'])->labels(['b'])->labels)->toBe(['b']);
    });
});

describe('options()', function () {
    it('merges recursively by default', function () {
        $chart = (new BaseChart)
            ->options(['a' => ['x' => 1, 'y' => 2], 'b' => 1])
            ->options(['a' => ['y' => 3, 'z' => 4]]);

        expect($chart->options)->toBe(['a' => ['x' => 1, 'y' => 3, 'z' => 4], 'b' => 1]);
    });

    it('replaces list items by index when merging', function () {
        $chart = (new BaseChart)
            ->options(['list' => [1, 2, 3]])
            ->options(['list' => [9]]);

        expect($chart->options['list'])->toBe([9, 2, 3]);
    });

    it('overwrites everything when asked to', function () {
        $chart = (new BaseChart)
            ->options(['a' => 1, 'b' => 2])
            ->options(['c' => 3], true);

        expect($chart->options)->toBe(['c' => 3]);
    });

    it('accepts Collections', function () {
        expect((new BaseChart)->options(collect(['a' => 1]))->options)->toBe(['a' => 1]);
    });

    it('wraps the plugins option in a whitespace-collapsed Raw value', function () {
        $chart = (new BaseChart)->options(['plugins' => "  function () {\n     return 1;\n  }  "]);

        expect($chart->options['plugins'])->toBeInstanceOf(Raw::class)
            ->and($chart->formatOptions())->toBe('{"plugins":function () { return 1; }}');
    });

    it('is fluent', function () {
        $chart = new BaseChart;

        expect($chart->options(['a' => 1]))->toBe($chart);
    });

    it('is cleared by reset()', function () {
        $chart = (new BaseChart)->options(['a' => 1]);

        expect($chart->reset())->toBe($chart)
            ->and($chart->options)->toBe([]);
    });
});

describe('plugins()', function () {
    it('overwrites by default', function () {
        $chart = (new BaseChart)->plugins(['a' => 1])->plugins(['b' => 2]);

        expect($chart->plugins)->toBe(['b' => 2]);
    });

    it('merges recursively when overwrite is false', function () {
        $chart = (new BaseChart)
            ->plugins(['a' => ['x' => 1]])
            ->plugins(['a' => ['y' => 2]], false);

        expect($chart->plugins)->toBe(['a' => ['x' => 1, 'y' => 2]]);
    });

    it('accepts Collections', function () {
        expect((new BaseChart)->plugins(collect(['a']))->plugins)->toBe(['a']);
    });
});

describe('simple setters', function () {
    it('sets and returns itself', function () {
        $chart = new BaseChart;

        expect($chart->type('bar'))->toBe($chart)
            ->and($chart->type)->toBe('bar')
            ->and($chart->height(200))->toBe($chart)
            ->and($chart->height)->toBe(200)
            ->and($chart->width(300))->toBe($chart)
            ->and($chart->width)->toBe(300)
            ->and($chart->loader(false))->toBe($chart)
            ->and($chart->loader)->toBeFalse()
            ->and($chart->loaderColor('#fff'))->toBe($chart)
            ->and($chart->loaderColor)->toBe('#fff')
            ->and($chart->load('/api'))->toBe($chart)
            ->and($chart->api_url)->toBe('/api')
            ->and($chart->setScriptAttribute('defer', 'defer'))->toBe($chart)
            ->and($chart->scriptAttributes)->toBe(['type' => 'text/javascript', 'defer' => 'defer']);
    });

    it('overrides a script attribute with the same key', function () {
        $chart = (new BaseChart)->setScriptAttribute('type', 'module');

        expect($chart->scriptAttributes)->toBe(['type' => 'module']);
    });

    it('sets container and script names only when given a string', function () {
        $chart = new BaseChart;

        expect($chart->container('my::container'))->toBe($chart)
            ->and($chart->container)->toBe('my::container');

        $chart->dataset('A', 'line', [1]);

        expect($chart->script('my::script'))->toBe($chart)
            ->and($chart->script)->toBe('my::script');
    });
});

describe('script()', function () {
    it('throws when there are no datasets and no api url', function () {
        (new BaseChart)->script();
    })->throws(Exception::class, 'No datasets provided, please provide at least one dataset to generate a chart');

    it('does not throw when only setting the script name', function () {
        $chart = (new BaseChart)->script('my::script');

        expect($chart->script)->toBe('my::script');
    });

    it('does not throw when an api url is set', function () {
        $chart = (new BaseChart)->load('/api');
        $chart->script('my::script');

        expect($chart->script)->toBe('my::script');
    });
});

describe('formatType()', function () {
    it('prefers the chart type', function () {
        $chart = (new BaseChart)->type('bar');
        $chart->dataset('A', 'line', [1]);

        expect($chart->formatType())->toBe('bar');
    });

    it('falls back to the first dataset type', function () {
        $chart = new BaseChart;
        $chart->dataset('A', 'line', [1]);
        $chart->dataset('B', 'bar', [1]);

        expect($chart->formatType())->toBe('line');
    });
});

describe('formatLabels()', function () {
    it('encodes labels as JSON', function () {
        expect((new BaseChart)->labels(['a', 'b'])->formatLabels())->toBe('["a","b"]');
    });

    it('encodes no labels as an empty array', function () {
        expect((new BaseChart)->formatLabels())->toBe('[]');
    });
});

describe('formatOptions()', function () {
    it('returns an empty string for empty options unless strict', function () {
        $chart = new BaseChart;

        expect($chart->formatOptions())->toBe('')
            ->and($chart->formatOptions(true))->toBe('[]');
    });

    it('encodes options as JSON', function () {
        $chart = (new BaseChart)->options(['a' => 1, 'b' => ['c' => true]]);

        expect($chart->formatOptions())->toBe('{"a":1,"b":{"c":true}}');
    });

    it('strips the outer braces when asked to', function () {
        $chart = (new BaseChart)->options(['a' => 1, 'b' => 2]);

        expect($chart->formatOptions(false, true))->toBe('"a":1,"b":2');
    });

    it('keeps Raw values unquoted', function () {
        $chart = (new BaseChart)->options(['cb' => (new BaseChart)->rawObject('function () {}')]);

        expect($chart->formatOptions())->toBe('{"cb":function () {}}');
    });
});

describe('formatPlugins()', function () {
    it('returns an empty string for no plugins unless strict', function () {
        $chart = new BaseChart;

        expect($chart->formatPlugins())->toBe('')
            ->and($chart->formatPlugins(true))->toBe('[]');
    });

    it('removes every double quote from the encoded plugins', function () {
        $chart = (new BaseChart)->plugins(['one', 'two']);

        expect($chart->formatPlugins())->toBe('[one,two]');
    });

    it('strips the outer brackets when asked to', function () {
        $chart = (new BaseChart)->plugins(['one', 'two']);

        expect($chart->formatPlugins(false, true))->toBe('one,two');
    });
});

describe('rawObject()', function () {
    it('wraps a string in a Raw value', function () {
        $raw = (new BaseChart)->rawObject('function () {}');

        expect($raw)->toBeInstanceOf(Raw::class)
            ->and(Json::encode(['a' => $raw]))->toBe('{"a":function () {}}');
    });
});

describe('formatDatasets() and api()', function () {
    it('pads dataset values to the number of labels and encodes them', function () {
        $chart = (new BaseChart)->labels(['a', 'b', 'c']);
        // The base format() is neutral, so use a subclass that exposes the labels it receives.
        $chart->datasets = [new class('A', 'line', [1]) extends DatasetClass
        {
            public function format(array $labels = []): array
            {
                return ['values' => $this->values, 'labels' => $labels];
            }
        }];

        expect($chart->formatDatasets())->toBe('[{"values":[1,0,0],"labels":["a","b","c"]}]')
            ->and($chart->api())->toBe($chart->formatDatasets());
    });

    it('encodes no datasets as an empty array', function () {
        expect((new BaseChart)->formatDatasets())->toBe('[]');
    });
});

describe('displayScriptAttributes()', function () {
    it('returns the attributes without echoing them', function () {
        $chart = (new BaseChart)->setScriptAttribute('defer', 'defer');

        ob_start();
        $returned = $chart->displayScriptAttributes();
        $echoed = ob_get_clean();

        expect($echoed)->toBe('')
            ->and($returned)->toBe(' type="text/javascript" defer="defer"');
    });

    it('escapes attribute keys and values', function () {
        $chart = (new BaseChart)->setScriptAttribute('nonce', '"><script>alert(1)</script>');
        $chart->scriptAttributes['on"x'] = 'a&b';

        expect($chart->displayScriptAttributes())
            ->toBe(' type="text/javascript" nonce="&quot;&gt;&lt;script&gt;alert(1)&lt;/script&gt;" on&quot;x="a&amp;b"');
    });
});

describe('jsonEncodeForScript()', function () {
    it('encodes strings with the script unsafe characters escaped', function () {
        $encoded = (new BaseChart)->jsonEncodeForScript('</script><!--"\'&');
        $escape = fn (string $hex) => chr(92).'u'.$hex;

        expect($encoded)->toBe('"'.$escape('003C').'/script'.$escape('003E').$escape('003C').'!--'
            .$escape('0022').$escape('0027').$escape('0026').'"');
    });

    it('keeps slashes readable', function () {
        expect((new BaseChart)->jsonEncodeForScript('/api/data?a=1'))->toBe('"/api/data?a=1"');
    });

    it('encodes arrays and keeps Raw values verbatim', function () {
        $chart = new BaseChart;

        expect($chart->jsonEncodeForScript(['pie2d', 'x']))->toBe('["pie2d","x"]')
            ->and($chart->jsonEncodeForScript(['f' => $chart->rawObject('function () {}')]))->toBe('{"f":function () {}}');
    });
});

describe('script context safety', function () {
    it('cannot be closed by labels, dataset names or option values', function () {
        $payload = '</script><script>alert(1)</script><!--';
        $chart = (new ConsoleTVs\Charts\Classes\Chartjs\Chart)->labels([$payload]);
        $chart->dataset($payload, 'line', [1]);
        $chart->options(['title' => $payload]);

        foreach ([$chart->formatLabels(), $chart->formatDatasets(), $chart->formatOptions(true), $chart->api()] as $output) {
            expect($output)->not->toContain('<')->not->toContain('>')
                ->and(json_decode($output, true))->not->toBeNull();
        }
        expect(json_decode($chart->formatLabels(), true))->toBe([$payload]);
    });

    it('keeps Raw callbacks unescaped in options', function () {
        $chart = (new BaseChart)->options(['cb' => new Raw('function (a) { return a < 1 && "x"; }')]);

        expect($chart->formatOptions(true))->toBe('{"cb":function (a) { return a < 1 && "x"; }}');
    });
});

describe('formatContainerOptions()', function () {
    it('renders css with the default height', function () {
        expect((new BaseChart)->formatContainerOptions())->toBe(" style='height: 400px !important;' ");
    });

    it('renders css with height and width', function () {
        $chart = (new BaseChart)->height(200)->width(300);

        expect($chart->formatContainerOptions('css'))
            ->toBe(" style='height: 200px !important;width: 300px !important;' ");
    });

    it('renders an empty css style when height and width are falsy', function () {
        $chart = (new BaseChart)->height(0);

        expect($chart->formatContainerOptions('css'))->toBe(" style='' ");
    });

    it('uses 100% for missing sizes with maxIfNull', function () {
        $chart = (new BaseChart)->height(0);

        expect($chart->formatContainerOptions('css', true))
            ->toBe(" style='height: 100% !important;width: 100% !important;' ");
    });

    it('renders js with integer sizes unquoted', function () {
        $chart = (new BaseChart)->height(200)->width(300);

        expect($chart->formatContainerOptions('js'))->toBe('height: 200, width: 300, ');
    });

    it('renders js with no width when it is null', function () {
        expect((new BaseChart)->formatContainerOptions('js'))->toBe('height: 400, ');
    });

    it('renders js with quoted 100% for missing sizes with maxIfNull', function () {
        $chart = (new BaseChart)->height(0);

        expect($chart->formatContainerOptions('js', true))->toBe("height: '100%', width: '100%', ");
    });

    it('renders html attributes for any other type', function () {
        $chart = (new BaseChart)->height(200)->width(300);

        expect($chart->formatContainerOptions('html'))->toBe(" height='200'  width='300' ");
    });

    it('renders html with only the height when width is null', function () {
        expect((new BaseChart)->formatContainerOptions('html'))->toBe(" height='400' ");
    });

    it('renders html with 100% for missing sizes with maxIfNull', function () {
        $chart = (new BaseChart)->height(0);

        expect($chart->formatContainerOptions('html', true))->toBe(" height='100%'  width='100%' ");
    });
});
