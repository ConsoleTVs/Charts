# Charts Support

Small, library independent building blocks. At the moment: printing JavaScript values inside JSON.

## Layout

| File | Role |
| --- | --- |
| `Raw.php` | Marks a string as verbatim JavaScript (a callback, a function call) that must not be quoted. |
| `Json.php` | `Json::encode()`, the only JSON encoder to use for page output. It prints `Raw` values unquoted. |
| `LegacyEncoder.php`, `compat.php` | Aliases `Balping\JsonRaw\Raw` and `Balping\JsonRaw\Encoder` to the classes above, for code written against the removed `balping/json-raw-encoder`. Deprecated, removed in 8.0.0. |

## Core concepts

`json_encode()` cannot print `function () {}`. A `Raw` therefore serializes to a unique placeholder string, and
`Json::encode()` replaces the quoted placeholder with the real text after encoding. Two consequences:

- A `Raw` only works when encoded through `Json::encode()`. A plain `json_encode()` prints the placeholder.
- The text is never escaped. A `Raw` built from user input is a script injection.

## Typical usage

```php
use ConsoleTVs\Charts\Support\Json;
use ConsoleTVs\Charts\Support\Raw;

$chart->options([
    'onClick' => new Raw('function (e) { go(e); }'),   // or $chart->rawObject('...')
]);

echo Json::encode(['cb' => new Raw('function () {}'), 'n' => 1]);
// {"cb":function () {},"n":1}
```

Chart views never call these directly: `BaseChart::formatOptions()`, `formatDatasets()` and
`jsonEncodeForScript()` pass the script safe flags (`JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP`)
to `Json::encode()`.

## Caveats

- `Json::encode()` returns `''` instead of throwing when `json_encode()` fails (for example invalid UTF-8), to stay
  compatible with the old encoder. Pass `JSON_THROW_ON_ERROR` to get the exception.
- The `Balping\JsonRaw\Replacer` class is not provided. A really installed balping package wins over the aliases.
- New code must not use the `Balping\JsonRaw\*` aliases.

## Related

`src/Classes/BaseChart.php` (`rawObject()`, `jsonEncodeForScript()`).
