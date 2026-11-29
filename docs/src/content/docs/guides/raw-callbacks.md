---
title: Raw JavaScript callbacks
description: Use rawObject() to put JavaScript functions into chart options, and why you must never put untrusted input into them.
sidebar:
  order: 4
---

Options are encoded as JSON, and JSON cannot hold a function. When a library wants a callback (a tooltip formatter, an
`onClick` handler) wrap the JavaScript in `rawObject()`. The value is printed **verbatim**, unquoted, inside the script.

```php
$chart->options([
    'onClick' => $chart->rawObject('function (event, items) { window.location = "/orders"; }'),
    'plugins' => [
        'tooltip' => [
            'callbacks' => [
                'label' => $chart->rawObject('(item) => item.formattedValue + " EUR"'),
            ],
        ],
    ],
]);
```

You can also build the wrapper yourself: `new \ConsoleTVs\Charts\Support\Raw('...')`. A `Raw` only works when it is
encoded with `ConsoleTVs\Charts\Support\Json::encode()`, which the package uses for all page output; a plain
`json_encode()` would print a placeholder string. Everything that is not `Raw` is escaped for a script context.

:::danger[A Raw value is code]
Everything inside `rawObject()` runs in your visitors' browsers with the page's privileges. **Never put untrusted
input into it**: not request data, not database content written by users, not a value from another system. Concatenating
such a value into a callback is a cross-site scripting hole. Pass data as normal options (they are escaped) and keep the
callback a constant string.
:::

## Where it works and where it does not

- `options()` of the chart and of a dataset accept `Raw` values anywhere in the array.
- A non empty **string** `plugins` option is treated as JavaScript and wrapped in a `Raw` for you, so the same rule
  applies to it.
- **`updatePayload()` throws a `LogicException`** when a dataset holds a `Raw` value, because code cannot travel inside
  an event. Options are not part of that payload, so callbacks in `options()` are fine for live updates.
- **`toArray()` (and so `json_encode($chart)` and Inertia props) throws a `LogicException`** naming the path of the
  offending value, for example `options.plugins.tooltip.callbacks.label`. Raw JavaScript cannot be sent as JSON without
  an `eval` on the front end, which would be an injection channel. Set callbacks in your front end component instead;
  see [Inertia](/integrations/inertia/).
