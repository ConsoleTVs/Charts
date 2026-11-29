<?php

use ConsoleTVs\Charts\Classes\DatasetClass;

// Covers DatasetClass: constructor state, the fluent setters, option merging
// and matchValues() padding and truncation.

it('stores name, type and values from the constructor', function () {
    $dataset = new DatasetClass('Users', 'line', [1, 2]);

    expect($dataset->name)->toBe('Users')
        ->and($dataset->type)->toBe('line')
        ->and($dataset->values)->toBe([1, 2])
        ->and($dataset->options)->toBe([])
        ->and($dataset->undefinedColor)->toBe('#22292F');
});

it('sets the type fluently', function () {
    $dataset = new DatasetClass('Users', 'line', []);

    expect($dataset->type('bar'))->toBe($dataset)
        ->and($dataset->type)->toBe('bar');
});

describe('values()', function () {
    it('replaces the values fluently', function () {
        $dataset = new DatasetClass('Users', 'line', [1]);

        expect($dataset->values([4, 5]))->toBe($dataset)
            ->and($dataset->values)->toBe([4, 5]);
    });

    it('accepts Collections', function () {
        $dataset = (new DatasetClass('Users', 'line', []))->values(collect([4, 5]));

        expect($dataset->values)->toBe([4, 5]);
    });
});

describe('options()', function () {
    it('merges recursively by default', function () {
        $dataset = (new DatasetClass('Users', 'line', []))
            ->options(['a' => ['x' => 1], 'b' => 1])
            ->options(['a' => ['y' => 2]]);

        expect($dataset->options)->toBe(['a' => ['x' => 1, 'y' => 2], 'b' => 1]);
    });

    it('overwrites when asked to', function () {
        $dataset = (new DatasetClass('Users', 'line', []))
            ->options(['a' => 1])
            ->options(['b' => 2], true);

        expect($dataset->options)->toBe(['b' => 2]);
    });

    it('converts Collections when merging', function () {
        $dataset = (new DatasetClass('Users', 'line', []))->options(['a' => 1])->options(collect(['b' => 2]));

        expect($dataset->options)->toBe(['a' => 1, 'b' => 2]);
    });

    it('converts Collections when overwriting', function () {
        $dataset = (new DatasetClass('Users', 'line', []))->options(['a' => 1])->options(collect(['b' => 2]), true);

        expect($dataset->options)->toBe(['b' => 2]);
    });
});

describe('matchValues()', function () {
    it('pads with zeros up to the requested count', function () {
        $dataset = new DatasetClass('Users', 'line', [1]);
        $dataset->matchValues(3);

        expect($dataset->values)->toBe([1, 0, 0]);
    });

    it('keeps extra values when not strict', function () {
        $dataset = new DatasetClass('Users', 'line', [1, 2, 3]);
        $dataset->matchValues(2);

        expect($dataset->values)->toBe([1, 2, 3]);
    });

    it('truncates extra values when strict', function () {
        $dataset = new DatasetClass('Users', 'line', [1, 2, 3]);
        $dataset->matchValues(2, true);

        expect($dataset->values)->toBe([1, 2]);
    });

    it('pads and truncates to exactly the count when strict', function () {
        $dataset = new DatasetClass('Users', 'line', [1]);
        $dataset->matchValues(3, true);

        expect($dataset->values)->toBe([1, 0, 0]);
    });

    it('is a no-op when the count already matches', function () {
        $dataset = new DatasetClass('Users', 'line', [1, 2]);
        $dataset->matchValues(2, true);

        expect($dataset->values)->toBe([1, 2]);
    });
});
