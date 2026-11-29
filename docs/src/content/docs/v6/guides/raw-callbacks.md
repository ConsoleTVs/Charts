---
title: Raw JavaScript callbacks
description: Use rawObject() in Charts 6.x to put JavaScript functions into chart options, and why you must never put untrusted input into them.
sidebar:
  order: 4
---

Options are encoded as JSON, and JSON cannot hold a function. When a library wants a callback, wrap the JavaScript in
`rawObject()`. The value is printed **verbatim**, unquoted, inside the script.

```php
$chart->options([
    'onClick' => $chart->rawObject('function (event, items) { window.location = "/orders"; }'),
]);
```

You can also use `new \ConsoleTVs\Charts\Support\Raw('...')`. A `Raw` only works when encoded with
`ConsoleTVs\Charts\Support\Json::encode()`, which the package uses for page output.

:::danger[A Raw value is code]
Everything inside `rawObject()` runs in your visitors' browsers with the page's privileges. **Never put untrusted input
into it**: not request data, not database content written by users. Concatenating such a value into a callback is a
cross-site scripting hole. Keep callbacks constant strings and pass data as normal options.
:::

A non empty **string** `plugins` option is treated as JavaScript too, and wrapped in a `Raw` for you, so the same rule
applies to it.

6.x also defines the aliases `Balping\JsonRaw\Raw` and `Balping\JsonRaw\Encoder`; they are removed in 8.x (see the
[upgrade guide](/upgrading/6x-to-8/#balpingjsonraw-aliases)).
