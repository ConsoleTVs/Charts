<?php

/*
 * Backward compatibility aliases for code written against the removed
 * `balping/json-raw-encoder` package. Each alias is registered only if the
 * name is not already taken (autoload on), so a really installed balping
 * package always wins and nothing conflicts.
 *
 * `Balping\JsonRaw\Replacer` is not supported.
 */

use ConsoleTVs\Charts\Support\LegacyEncoder;
use ConsoleTVs\Charts\Support\Raw;

if (!class_exists('Balping\JsonRaw\Raw')) {
    /** @deprecated Use \ConsoleTVs\Charts\Support\Raw. Removed in 8.0.0. */
    class_alias(Raw::class, 'Balping\JsonRaw\Raw');
}

if (!class_exists('Balping\JsonRaw\Encoder')) {
    /** @deprecated Use \ConsoleTVs\Charts\Support\Json. Removed in 8.0.0. */
    class_alias(LegacyEncoder::class, 'Balping\JsonRaw\Encoder');
}
