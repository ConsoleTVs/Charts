<?php

namespace ConsoleTVs\Charts\Features\C3;

/**
 * C3 support is dropped in 8.0.0.
 *
 * @deprecated Deprecated since 6.11.0, removed in 8.0.0 (C3 is effectively unmaintained upstream). Use another library.
 */
trait Chart
{
    /**
     * Determines if the chart legend will be displayed.
     *
     * @param bool $display
     *
     * @return self
     */
    public function legend(bool $display)
    {
        return $this->options([
            'legend' => [
                'show' => $display,
            ],
        ]);
    }

    /**
     * Determines if the chart grid will be shown.
     *
     * @param bool $display
     *
     * @return self
     */
    public function grid(bool $display)
    {
        return $this->options([
            'grid' => [
                'x' => [
                    'show' => $display,
                ],
                'y' => [
                    'show' => $display,
                ],
            ],
        ]);
    }

    /**
     * Determines if the chart tooltip will be shown.
     *
     * @param bool $display
     *
     * @return self
     */
    public function tooltip(bool $display)
    {
        return $this->options([
            'tooltip' => [
                'show' => $display,
            ],
        ]);
    }
}
