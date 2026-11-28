<?php

use ConsoleTVs\Charts\Classes\BaseChart;
use ConsoleTVs\Charts\Support\Raw;

// The real balping/json-raw-encoder is no longer installed, so these exercise
// the aliases from src/Support/compat.php. With the real package installed the
// aliases are skipped (class_exists) and Json::encode() recognises its Raw by
// getId()/getValue(); that path cannot be tested without defining the real class.
describe('Balping aliases', function () {
    it('aliases Balping Raw and Encoder', function () {
        expect(class_exists('Balping\JsonRaw\Raw'))->toBeTrue()
            ->and(class_exists('Balping\JsonRaw\Encoder'))->toBeTrue();
    });

    it('emits a legacy Raw given to options() verbatim', function () {
        $chart = (new BaseChart)->options(['cb' => new \Balping\JsonRaw\Raw('function(){}')]);

        expect($chart->formatOptions())->toBe('{"cb":function(){}}');
    });

    it('encodes through the legacy Encoder', function () {
        $raw = new \Balping\JsonRaw\Raw('f');

        expect(\Balping\JsonRaw\Encoder::encode(['a' => $raw, 'b' => '/'], JSON_UNESCAPED_SLASHES))->toBe('{"a":f,"b":"/"}')
            ->and(\Balping\JsonRaw\Encoder::encode([1]))->toBe('[1]');
    });

    it('makes rawObject() return the new Raw, which is also a legacy Raw', function () {
        $raw = (new BaseChart)->rawObject('x');

        expect($raw)->toBeInstanceOf(Raw::class)
            ->and($raw instanceof \Balping\JsonRaw\Raw)->toBeTrue();
    });
});
