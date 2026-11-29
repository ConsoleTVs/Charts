<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Support;

use JsonSerializable;

/**
 * A piece of JavaScript (or any literal) that must be printed verbatim
 * instead of as a JSON string, typically a callback.
 *
 * `json_encode()` cannot emit unquoted code, so a Raw value serializes to a
 * unique placeholder id; [Json::encode()] swaps that (quoted) placeholder for
 * the real value after encoding. Because of that, a Raw only works when it is
 * encoded through [Json::encode()]: a plain `json_encode()` prints the
 * placeholder string.
 *
 * The value is never escaped or validated. Never put untrusted input in a Raw.
 *
 * `__toString()` is intentionally not implemented: casting a Raw to string
 * would be an easy way to leak unescaped code into places that expect text.
 *
 * Example:
 *
 *     $chart->options(['onClick' => new Raw('function (e) { go(e); }')]);
 *
 * @see Json::encode()
 */
class Raw implements JsonSerializable
{
    /**
     * Unique placeholder. Only `[a-z0-9_]`, so no JSON escaping flag can
     * alter it, and 128 random bits make a collision with user data
     * practically impossible.
     */
    private readonly string $id;

    /**
     * Creates a Raw and gives it a fresh random placeholder id.
     *
     * Example:
     *
     *     $callback = new Raw('function (value) { return value + "%"; }');
     *
     * @param string $value The literal to print verbatim. It is never escaped
     *                      or validated; never build it from untrusted input.
     */
    public function __construct(
        /**
         * The literal that replaces the placeholder, exactly as given.
         * Never escaped or validated, so it must never contain untrusted input.
         */
        private readonly string $value
    ) {
        $this->id = '__charts_raw_'.bin2hex(random_bytes(16));
    }

    /**
     * Returns the placeholder and, while [Json::encode()] is running,
     * registers this Raw with it. That catches Raw values that only come into
     * existence inside another object's `jsonSerialize()`, which a walk of the
     * input could never see.
     *
     * Example:
     *
     *     json_encode(new Raw('1 + 1')); // "__charts_raw_..." (the placeholder, not the value)
     *     Json::encode(new Raw('1 + 1')); // 1 + 1
     *
     * @return string The placeholder written by `json_encode()`.
     */
    public function jsonSerialize(): string
    {
        Json::register($this);

        return $this->id;
    }

    /**
     * Returns the placeholder id that stands for this Raw during encoding.
     * [Json::encode()] uses it to find and replace the quoted placeholder.
     *
     * Example:
     *
     *     $raw = new Raw('x');
     *     $raw->getId() === $raw->jsonSerialize(); // true
     *
     * @return string The placeholder id; unique per instance.
     */
    public function getId(): string
    {
        return $this->id;
    }

    /**
     * Returns the literal that replaces the placeholder in the encoded JSON.
     *
     * Example:
     *
     *     (new Raw('function () {}'))->getValue(); // "function () {}"
     *
     * @return string The literal that replaces the placeholder.
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
