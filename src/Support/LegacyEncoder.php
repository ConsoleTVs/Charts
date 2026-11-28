<?php

namespace ConsoleTVs\Charts\Support;

/**
 * Drop-in stand-in for `Balping\JsonRaw\Encoder`, registered by `compat.php`
 * only when the real package is not installed.
 *
 * `Balping\JsonRaw\Replacer` is deliberately not provided.
 *
 * @deprecated Use [Json::encode()]. Will be removed in 8.0.0.
 */
final class LegacyEncoder
{
    /**
     * Same call shape as the old encoder: `encode($value, $flags, $depth)`.
     *
     * Example:
     *
     *     \Balping\JsonRaw\Encoder::encode(['cb' => new \Balping\JsonRaw\Raw('function () {}')]);
     *
     * @deprecated Use [Json::encode()]. Will be removed in 8.0.0.
     */
    public static function encode(mixed $value, mixed ...$args): string
    {
        return Json::encode($value, ...$args);
    }
}
