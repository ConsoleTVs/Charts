<?php

/**
 * Hand-rolled snapshot helpers.
 *
 * Snapshots live in tests/__snapshots__/<name>.snap. A missing or different
 * snapshot fails the test, unless the UPDATE_SNAPSHOTS=1 environment variable
 * is set, in which case the file is (re)written with the actual output:
 *
 *     UPDATE_SNAPSHOTS=1 composer test
 *
 * Always review the resulting `git diff tests/__snapshots__` before committing.
 */

/**
 * Asserts that $actual equals the stored snapshot called $name.
 *
 * @param string $actual Output produced by the code under test.
 * @param string $name   Snapshot path relative to tests/__snapshots__, without extension.
 */
function assertMatchesSnapshot(string $actual, string $name): void
{
    $path = __DIR__.'/../__snapshots__/'.$name.'.snap';

    if (getenv('UPDATE_SNAPSHOTS') === '1') {
        if (!is_dir(dirname($path))) {
            mkdir(dirname($path), 0777, true);
        }
        file_put_contents($path, $actual);
    }

    expect(is_file($path))->toBeTrue("Missing snapshot [{$name}]. Run with UPDATE_SNAPSHOTS=1 to create it.");
    expect($actual)->toBe(file_get_contents($path));
}
