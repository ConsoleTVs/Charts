<?php

namespace ConsoleTVs\Charts\Support;

use Illuminate\Contracts\Support\Arrayable;
use JsonException;
use JsonSerializable;
use Traversable;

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
     * The value is walked through arrays, [Arrayable], [Traversable],
     * [JsonSerializable] objects and the public properties of plain objects,
     * mirroring what `json_encode()` itself visits. The legacy
     * `\Balping\JsonRaw\Raw` is recognised too if that class is loaded.
     * Output is byte-identical to `json_encode()` for values without Raw.
     *
     * Raw values created inside a `jsonSerialize()` are registered while
     * `json_encode()` runs (see [Raw::jsonSerialize()]); the walk exists for
     * the legacy balping Raw, which cannot do that.
     *
     * Failures: the old encoder silently returned `false` (printed as an empty
     * string) when `json_encode()` failed, e.g. on invalid UTF-8. To stay
     * non-breaking this method returns `''` in that case. Pass
     * `JSON_THROW_ON_ERROR` in `$flags` to get a [JsonException] instead.
     *
     * Example:
     *
     *     Json::encode(['a' => new Raw('function () {}'), 'b' => 1]);
     *     // {"a":function () {},"b":1}
     *
     * @param mixed $value Anything `json_encode()` accepts, plus Raw values.
     * @param int   $flags `json_encode()` flags.
     * @param int   $depth Maximum nesting depth, also bounds the Raw search.
     *
     * @throws JsonException Only when `$flags` contains `JSON_THROW_ON_ERROR`.
     */
    public static function encode(mixed $value, int $flags = 0, int $depth = 512): string
    {
        // Raws of the legacy balping class cannot register themselves, so they are found by walking.
        $raws = [];
        self::collect($value, $raws, $depth);

        $outer = self::$registry;
        self::$registry = [];

        try {
            $json = json_encode($value, $flags | JSON_THROW_ON_ERROR, $depth);
            $raws += self::$registry;
        } catch (JsonException $e) {
            if ($flags & JSON_THROW_ON_ERROR) {
                throw $e;
            }

            return '';
        } finally {
            self::$registry = $outer;
        }

        return $raws === [] ? $json : strtr($json, $raws);
    }

    /**
     * Collects `'"<id>"' => value` pairs for every Raw reachable from $value.
     *
     * It walks arrays, [Arrayable], [JsonSerializable], [Traversable] and
     * plain objects, the same containers `json_encode()` descends into. The
     * walk is needed for the legacy balping Raw, which cannot register itself.
     * The depth counter stops runaway recursion on cyclic structures.
     *
     * @param mixed                 $value Any value being encoded.
     * @param array<string, mixed>  $raws  Accumulator, passed by reference.
     * @param int                   $depth Remaining levels to descend; guards against cycles.
     */
    private static function collect(mixed $value, array &$raws, int $depth): void
    {
        if ($depth < 0) {
            return;
        }

        // Compared by name: the real package is optional and unknown to static analysis.
        if ($value instanceof Raw || (is_object($value) && $value::class === 'Balping\JsonRaw\Raw')) {
            $raws['"'.$value->getId().'"'] = $value->getValue();

            return;
        }

        if ($value instanceof Arrayable) {
            $value = $value->toArray();
        } elseif ($value instanceof JsonSerializable) {
            $value = $value->jsonSerialize();
        } elseif ($value instanceof Traversable) {
            $value = iterator_to_array($value);
        } elseif (is_object($value)) {
            $value = get_object_vars($value);
        }

        if (!is_array($value)) {
            return;
        }

        foreach ($value as $item) {
            self::collect($item, $raws, $depth - 1);
        }
    }
}
