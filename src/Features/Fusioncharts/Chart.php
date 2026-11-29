<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Features\Fusioncharts;

/**
 * Fluent FusionCharts helpers for
 * [\ConsoleTVs\Charts\Classes\Fusioncharts\Chart].
 *
 * Each method writes FusionCharts chart attributes (`caption`,
 * `subCaption`, `yAxisName`, `exportenabled`, ...) through `options()` and
 * returns the chart. The trait relies on the host class providing
 * `options()` ([\ConsoleTVs\Charts\Classes\BaseChart]).
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Fusioncharts\Chart;
 *     $chart->title('Sales')->subtitle('2024')->label('Revenue')->export(true);
 *
 * @see \ConsoleTVs\Charts\Classes\Fusioncharts\Chart
 */
trait Chart
{
    /**
     * Sets the text printed next to the y axis (FusionCharts `yAxisName`).
     *
     * Example:
     *
     *     $chart->label('Revenue');
     *
     * @param string $label The axis name.
     *
     * @return static
     */
    public function label(string $label): static
    {
        return $this->options([
            'yAxisName' => $label,
        ]);
    }

    /**
     * Sets the chart title and its font (FusionCharts `caption` and the
     * `captionFont*` attributes).
     *
     * Example:
     *
     *     $chart->title('Sales');
     *     $chart->title('Sales', 20, '#000000', false, 'Arial');
     *
     * @param string $title       The title text.
     * @param int    $font_size   Font size in pixels.
     * @param string $color       CSS font color.
     * @param bool   $bold        True for a bold title.
     * @param string $font_family CSS font family list.
     *
     * @return static
     */
    public function title(
        string $title,
        int $font_size = 16,
        string $color = '#3D4852',
        bool $bold = true,
        string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif"
    ): static {
        return $this->options([
            'caption'          => $title,
            'captionFontSize'  => $font_size,
            'captionFontColor' => $color,
            'captionFontBold'  => $bold,
            'captionFont'      => $font_family,
        ]);
    }

    /**
     * Sets the chart subtitle and its font (FusionCharts `subCaption` and
     * the `subCaptionFont*` attributes).
     *
     * Example:
     *
     *     $chart->subtitle('2024');
     *
     * @param string $subtitle    The subtitle text.
     * @param int    $font_size   Font size in pixels.
     * @param string $color       CSS font color.
     * @param bool   $bold        True for a bold subtitle.
     * @param string $font_family CSS font family list.
     *
     * @return static
     */
    public function subtitle(
        string $subtitle,
        int $font_size = 12,
        string $color = '#3D4852',
        bool $bold = true,
        string $font_family = "'Helvetica Neue', 'Helvetica', 'Arial', sans-serif"
    ): static {
        return $this->options([
            'subCaption'          => $subtitle,
            'subCaptionFontSize'  => $font_size,
            'subCaptionFontColor' => $color,
            'subCaptionFontBold'  => $bold,
            'subCaptionFont'      => $font_family,
        ]);
    }

    /**
     * Shows or hides the FusionCharts export menu (`exportenabled`) and
     * chooses where the export is generated (`exportatclient`).
     *
     * Example:
     *
     *     $chart->export(true);        // export in the browser
     *     $chart->export(true, false); // export on the FusionCharts server
     *
     * @param bool $export True to enable the export menu.
     * @param bool $client True to render the export in the browser instead of on a server.
     *
     * @return static
     */
    public function export(bool $export, bool $client = true): static
    {
        return $this->options([
            'exportenabled'  => $export,
            'exportatclient' => $client,
        ]);
    }
}
