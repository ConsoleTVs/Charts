<?php

use ConsoleTVs\Charts\Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Pest bootstrap
|--------------------------------------------------------------------------
|
| Every test under tests/ runs on top of Orchestra Testbench so that the
| package service provider, the Blade engine and the `charts::` view
| namespace are available. Snapshot helpers live in tests/Support/snapshot.php.
|
*/

uses(TestCase::class)->in('Unit', 'Feature');

require_once __DIR__.'/Support/snapshot.php';
require_once __DIR__.'/Support/helpers.php';
