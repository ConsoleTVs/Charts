<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Support;

use JsonException;

/**
 * JSON encoder that can emit [Raw] values (callbacks) unquoted.
 *
 * Replaces the archived `balping/json-raw-encoder` package (GPL-3.0). The
 * technique: collect every Raw in the value, let `json_encode()` write each as
 * its quoted placeholder id, then replace `"<id>"` with the raw text in a
 * single `strtr` pass.
 *
 * Every JSON fragment the package prints into a page goes through
 * [encode()], so use it (not `json_encode()`) whenever a value may contain a
 * Raw. The class is final and only has static methods.
 *
 * Example:
 *
 *     use ConsoleTVs\Charts\Support\Json;
 *     use ConsoleTVs\Charts\Support\Raw;
 *
 *     echo Json::encode(['onClick' => new Raw('function () { go(); }')]);
 *     // {"onClick":function () { go(); }}
 *
 * @see Raw
 */
final class Json
{
    /**
     * Raws seen by `json_encode()` during the current [encode()] call, keyed
     * by quoted placeholder. Null when no encode is running.
     *
     * @var array<string, string>|null
     */
    private static ?array $registry = null;

    /**
     * Records a Raw seen by `json_encode()` so [encode()] can swap its
     * placeholder for the real text.
     *
     * Called by [Raw::jsonSerialize()] only; a no-op outside [encode()], so a
     * Raw serialized by a plain `json_encode()` just prints its placeholder.
     *
     * Example:
     *
     *     // Inside Raw::jsonSerialize(), while Json::encode() is running:
     *     Json::register($this);
     *
     * @param Raw $raw The Raw being serialized.
     *
     * @internal
     */
    public static function register(Raw $raw): void
    {
        if (self::$registry !== null) {
            self::$registry['"'.$raw->getId().'"'] = $raw->getValue();
        }
    }

    /**
     * Encodes a value to JSON, printing [Raw] values verbatim.
     *
     * Every [Raw] registers itself while `json_encode()` serializes it (see
     * [Raw::jsonSerialize()]), including Raw values that only come into
     * existence inside another object's `jsonSerialize()`. Output is
     * byte-identical to `json_encode()` for values without Raw.
     *
     * Failures: when `json_encode()` fails, e.g. on invalid UTF-8, this method
     * returns `''` so a bad label cannot break the whole page. Pass
     * `JSON_THROW_ON_ERROR` in `$flags` to get a [JsonException] instead.
     *
     * Example:
     *
     *     Json::encode(['a' => new Raw('function () {}'), 'b' => 1]);
     *     // {"a":function () {},"b":1}
     *
     * @param mixed $value Anything `json_encode()` accepts, plus Raw values.
     * @param int   $flags `json_encode()` flags.
     * @param int<1, max> $depth Maximum nesting depth.
     *
     * @throws JsonException Only when `$flags` contains `JSON_THROW_ON_ERROR`.
     */
    public static function encode(mixed $value, int $flags = 0, int $depth = 512): string
    {
        $outer = self::$registry;
        self::$registry = [];

        try {
            $json = json_encode($value, $flags | JSON_THROW_ON_ERROR, $depth);
            $raws = self::$registry;
        } catch (JsonException $e) {
            if ($flags & JSON_THROW_ON_ERROR) {
                throw $e;
            }

            return '';
        } finally {
            self::$registry = $outer;
        }

        return strtr($json, $raws);
    }
}
