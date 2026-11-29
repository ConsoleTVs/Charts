<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Chartjs;

use Illuminate\Support\Collection;

/**
 * Fluent Chart.js dataset helpers for
 * [\ConsoleTVs\Charts\Classes\Chartjs\Dataset].
 *
 * Each method writes one Chart.js dataset option through `options()` and
 * returns the dataset. The trait relies on the host class providing
 * `options()` ([\ConsoleTVs\Charts\Classes\DatasetClass]).
 *
 * Example:
 *
 *     $chart->dataset('Users', 'line', [1, 2, 3])
 *         ->color('#3490DC')
 *         ->backgroundColor('rgba(52, 144, 220, 0.2)')
 *         ->fill(true)
 *         ->lineTension(0.3);
 *
 * @see \ConsoleTVs\Charts\Classes\Chartjs\Dataset
 */
trait Dataset
{
    /**
     * Sets the line or border color (Chart.js `borderColor`).
     *
     * A list gives one color per point, which is what bar and pie datasets
     * expect. A Collection is converted to an array.
     *
     * Example:
     *
     *     $dataset->color('#3490DC');
     *     $dataset->color(['#E3342F', '#38C172']);
     *
     * @param string|array<int|string, mixed>|Collection<int|string, mixed> $color A CSS color, or a list of them.
     *
     * @return static
     */
    public function color(string|array|Collection $color): static
    {
        if ($color instanceof Collection) {
            $color = $color->toArray();
        }

        return $this->options([
            'borderColor' => $color,
        ]);
    }

    /**
     * Sets the fill color (Chart.js `backgroundColor`): the area under a
     * line, or the body of bars and pie slices.
     *
     * A Collection is converted to an array.
     *
     * Example:
     *
     *     $dataset->backgroundColor('rgba(52, 144, 220, 0.2)');
     *     $dataset->backgroundColor(['#E3342F', '#38C172']);
     *
     * @param string|array<int|string, mixed>|Collection<int|string, mixed> $color A CSS color, or a list of them.
     *
     * @return static
     */
    public function backgroundColor(string|array|Collection $color): static
    {
        if ($color instanceof Collection) {
            $color = $color->toArray();
        }

        return $this->options([
            'backgroundColor' => $color,
        ]);
    }

    /**
     * Fills or empties the area below a line (Chart.js `fill`).
     *
     * Example:
     *
     *     $dataset->fill(false); // a plain line without an area
     *
     * @param bool $filled True to fill the area.
     *
     * @return static
     */
    public function fill(bool $filled): static
    {
        return $this->options([
            'fill' => $filled,
        ]);
    }

    /**
     * Sets how curved a line is between two points (Chart.js `tension`,
     * called `lineTension` before Chart.js 3; the method keeps its name).
     *
     * Chart.js 3 also changed the default from `0.4` to `0`, so lines are
     * straight unless you call this.
     *
     * Example:
     *
     *     $dataset->lineTension(0);   // straight segments
     *     $dataset->lineTension(0.4); // smooth curve
     *
     * @param float $tension Bezier curve tension, `0` for straight lines.
     *
     * @return static
     */
    public function lineTension(float $tension): static
    {
        return $this->options([
            'tension' => $tension,
        ]);
    }

    /**
     * Draws the line dashed instead of solid, using the given dash and gap
     * lengths (Chart.js `borderDash`).
     *
     * Example:
     *
     *     $dataset->dashed();        // dashes of 5 pixels
     *     $dataset->dashed([10, 5]); // 10 pixels on, 5 off
     *
     * @param array<int|string, mixed> $dashed Alternating dash and gap lengths in pixels.
     *
     * @return static
     */
    public function dashed(array $dashed = [5]): static
    {
        return $this->options([
            'borderDash' => $dashed,
        ]);
    }

    /**
     * Sets the dataset label (Chart.js `label`).
     *
     * An explicit label takes precedence over the dataset name given to
     * `dataset()`, which [\ConsoleTVs\Charts\Classes\Chartjs\Dataset::format()]
     * only uses when no label was set.
     *
     * Example:
     *
     *     $dataset->label('Active users');
     *
     * @param string $label The legend and tooltip text of the series.
     *
     * @return static
     */
    public function label(string $label): static
    {
        return $this->options([
            'label' => $label,
        ]);
    }
}
