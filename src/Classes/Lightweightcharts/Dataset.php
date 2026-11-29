<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes\Lightweightcharts;

use ConsoleTVs\Charts\Classes\DatasetClass;
use ConsoleTVs\Charts\Features\Lightweightcharts\Dataset as DatasetFeatures;

/**
 * One Lightweight Charts series. The type picks the series (`line`, `area`,
 * `bar`, `candlestick`, `histogram` or `baseline`), the options are the
 * series options (`color`, `lineWidth`, `upColor`, ...) and every value
 * becomes a point whose `time` is the chart label at the same position.
 *
 * A value is one of: a number (`{time, value}`, for line, area, histogram and
 * baseline), a list of four numbers `[open, high, low, close]` (an OHLC
 * point, for bar and candlestick), an array with its own keys such as
 * `['value' => 3, 'color' => '#f00']` or `['open' => ...]` (merged into the
 * point, and its `time` wins over the label) or `null` (a gap, kept as a
 * time only point).
 *
 * Example:
 *
 *     $chart->labels(['2025-01-02', '2025-01-03'])
 *         ->dataset('Price', 'candlestick', [[100, 104, 99, 101], [101, 105, 100, 104]]);
 *
 * @see Chart
 * @see \ConsoleTVs\Charts\Features\Lightweightcharts\Dataset
 */
class Dataset extends DatasetClass
{
    use DatasetFeatures;

    /**
     * Keys of an OHLC point, in the order of a four number list value.
     *
     * Example:
     *
     *     array_combine(Dataset::OHLC, [100, 104, 99, 101]); // ['open' => 100, 'high' => 104, ...]
     */
    public const array OHLC = ['open', 'high', 'low', 'close'];

    /**
     * Creates a Lightweight Charts dataset. It only forwards to the parent
     * constructor and sets no default options.
     *
     * Example:
     *
     *     $dataset = new \ConsoleTVs\Charts\Classes\Lightweightcharts\Dataset('Close', 'line', [1, 2]);
     *
     * @param string $name   Series name; it is not drawn, but identifies the series in the payload.
     * @param string $type   Series type: `line`, `area`, `bar`, `candlestick`, `histogram` or `baseline`; case is ignored.
     * @param array<int|string, mixed> $values One value per label, see the class documentation for the accepted shapes.
     */
    public function __construct(string $name, string $type, array $values)
    {
        parent::__construct($name, $type, $values);
    }

    /**
     * Formats the dataset as `{type, name, data, options, pane?}`.
     *
     * `data` is the list of points, each with a `time` taken from `$labels`.
     * Values past the last label have no time and are dropped. `options` are
     * the series options without `pane`, which has its own key because the
     * script passes it to `addSeries()` as the pane index (see [pane()]).
     *
     * Example:
     *
     *     (new Dataset('Close', 'Line', [1.5, null]))->format(['2025-01-02', '2025-01-03']);
     *     // ['type' => 'line', 'name' => 'Close', 'options' => [],
     *     //  'data' => [['time' => '2025-01-02', 'value' => 1.5], ['time' => '2025-01-03']]]
     *
     * @param array<int|string, mixed> $labels The chart labels, used as the time of each point.
     *
     * @return array<string, mixed>
     *
     * @throws \ValueError When a list value does not have exactly four numbers.
     */
    #[\Override]
    public function format(array $labels = []): array
    {
        $options = $this->options;
        unset($options['pane']);

        $labels = array_values($labels);
        $points = [];
        foreach (array_values($this->values) as $index => $value) {
            if (!array_key_exists($index, $labels)) {
                break;
            }

            $points[] = match (true) {
                $value === null => ['time' => $labels[$index]],
                is_array($value) && array_is_list($value) => ['time' => $labels[$index]] + array_combine(self::OHLC, $value),
                is_array($value) => array_merge(['time' => $labels[$index]], $value),
                default => ['time' => $labels[$index], 'value' => $value],
            };
        }

        $formatted = [
            'type' => strtolower($this->type),
            'name' => $this->name,
            'options' => $options,
            'data' => $points,
        ];

        return isset($this->options['pane']) ? $formatted + ['pane' => $this->options['pane']] : $formatted;
    }
}
