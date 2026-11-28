<?php

/*
|--------------------------------------------------------------------------
| Generated JavaScript smoke test
|--------------------------------------------------------------------------
|
| Extracts the body of every rendered <script> (inline and API mode, with the
| document already complete or still loading) and runs it twice with Node in a
| stubbed browser, catching syntax errors and re-execution collisions. Skipped
| when `node` is not installed; CI installs it.
|
*/

foreach (chartLibraries() as $library => [$class, $view]) {
    foreach (['inline', 'api'] as $mode) {
        foreach (['loading', 'complete'] as $state) {
            it("runs the {$library} {$mode} script twice while the document is {$state}", function () use ($class, $mode, $state) {
                exec('node --version 2>&1', $output, $code);
                if ($code !== 0) {
                    $this->markTestSkipped('node is not installed');
                }

                $chart = makeChart($class);
                if ($mode === 'api') {
                    $chart->load('/api/chart-data');
                }
                preg_match_all('#<script[^>]*>(.*?)</script>#s', $chart->script()->render(), $matches);

                $file = tempnam(sys_get_temp_dir(), 'chart').'.js';
                file_put_contents($file, implode("\n", $matches[1]));
                $output = [];
                exec('node '.escapeshellarg(__DIR__.'/../Support/run-script.js').' '.escapeshellarg($file).' '.$state.' 2>&1', $output, $code);
                unlink($file);

                expect($code)->toBe(0, implode("\n", $output));
            });
        }
    }
}
