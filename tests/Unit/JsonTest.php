<?php

use ConsoleTVs\Charts\Support\Json;
use ConsoleTVs\Charts\Support\Raw;
use Illuminate\Support\Collection;

// Covers Support\Json::encode() and Support\Raw: parity with json_encode(),
// verbatim Raw values at any depth, error handling and the legacy Raw.

describe('Json::encode', function () {
    it('encodes scalars and nested arrays like json_encode', function () {
        $value = ['a' => 1, 'b' => [true, null, 1.5, 'x'], 'c' => ['d' => []]];

        expect(Json::encode($value))->toBe(json_encode($value))
            ->and(Json::encode('str'))->toBe('"str"')
            ->and(Json::encode(null))->toBe('null')
            ->and(Json::encode(3))->toBe('3');
    });

    it('emits a top level Raw verbatim', function () {
        expect(Json::encode(new Raw('function () {}')))->toBe('function () {}');
    });

    it('emits nested and multiple Raw values verbatim', function () {
        $json = Json::encode(['a' => new Raw('1 + 1'), 'b' => ['c' => [new Raw('x'), new Raw('y')]]]);

        expect($json)->toBe('{"a":1 + 1,"b":{"c":[x,y]}}');
    });

    it('emits the same Raw used twice verbatim both times', function () {
        $raw = new Raw('f');

        expect(Json::encode([$raw, $raw]))->toBe('[f,f]');
    });

    it('finds Raw inside a Collection', function () {
        expect(Json::encode(Collection::make(['a' => new Raw('f')])))->toBe('{"a":f}');
    });

    it('finds Raw inside a JsonSerializable', function () {
        $object = new class implements JsonSerializable
        {
            public function jsonSerialize(): mixed
            {
                return ['cb' => new Raw('g')];
            }
        };

        expect(Json::encode(['o' => $object]))->toBe('{"o":{"cb":g}}');
    });

    it('finds Raw inside a Traversable and the public properties of an object', function () {
        $std = (object) ['cb' => new Raw('h')];

        expect(Json::encode(new ArrayIterator(['a' => new Raw('i')])))->toBe('{"a":i}')
            ->and(Json::encode(['s' => $std]))->toBe('{"s":{"cb":h}}');
    });

    it('applies the flags to strings but never to Raw values', function () {
        $json = Json::encode(
            ['s' => '</a>&\'"', 'r' => new Raw('a < b && "x"')],
            JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
        );

        $u = fn (string $hex) => '\\'.'u'.$hex;

        expect($json)->toBe('{"s":"'.$u('003C').'\/'.'a'.$u('003E').$u('0026').$u('0027').$u('0022').'","r":a < b && "x"}');
    });

    it('respects JSON_UNESCAPED_SLASHES', function () {
        expect(Json::encode(['a' => '/x', 'r' => new Raw('/y/')], JSON_UNESCAPED_SLASHES))->toBe('{"a":"/x","r":/y/}');
    });

    it('works with JSON_PRETTY_PRINT', function () {
        expect(Json::encode(['r' => new Raw('f')], JSON_PRETTY_PRINT))->toBe("{\n    \"r\": f\n}");
    });

    it('leaves a string that looks like a placeholder of another id untouched', function () {
        $raw = new Raw('real');
        $fake = '__charts_raw_'.str_repeat('0', 32);

        expect(Json::encode([$fake, $raw]))->toBe('["'.$fake.'",real]');
    });

    it('gives each Raw a distinct placeholder', function () {
        expect((new Raw('a'))->getId())->not->toBe((new Raw('a'))->getId())
            ->and((new Raw('a'))->getId())->toMatch('/^__charts_raw_[0-9a-f]{32}$/');
    });

    it('exposes the id and the value and serializes to the id', function () {
        $raw = new Raw('v');

        expect($raw->getValue())->toBe('v')
            ->and($raw->jsonSerialize())->toBe($raw->getId());
    });

    it('returns an empty string when json_encode fails, as the old encoder did', function () {
        expect(Json::encode(["\xB1\x31"]))->toBe('');
    });

    it('throws a JsonException on failure when JSON_THROW_ON_ERROR is requested', function () {
        Json::encode(["\xB1\x31"], JSON_THROW_ON_ERROR);
    })->throws(JsonException::class);

    it('does not loop forever on a self referencing object', function () {
        $a = new stdClass;
        $a->self = $a;

        expect(Json::encode($a, JSON_PARTIAL_OUTPUT_ON_ERROR, 5))->toBeString();
    });
});
