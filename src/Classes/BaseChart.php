<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Classes;

use ConsoleTVs\Charts\Support\Json;
use ConsoleTVs\Charts\Support\Raw;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;
use JsonSerializable;

/**
 * Library independent chart: holds all the state and the fluent setters, and
 * renders the `charts::<lib>.container` / `charts::<lib>.script` views.
 *
 * You normally extend a library subclass (for example
 * [\ConsoleTVs\Charts\Classes\Chartjs\Chart]) rather than this class. The
 * subclass picks the view names, the dataset class and the default options;
 * this class does everything else: it stores the labels, datasets, options and
 * loading settings in public properties, and its `format*()` methods turn that
 * state into the JavaScript fragments the Blade views print.
 *
 * Every setter returns the chart (`static`), so calls chain. The only
 * exceptions are [dataset()], which returns the new dataset, and
 * [container()] / [script()], which return the rendered view when called
 * without arguments. All properties and methods are natively typed and the
 * file uses `strict_types`, so a wrong argument type throws a `TypeError`.
 *
 * Example:
 *
 *     $chart = new \ConsoleTVs\Charts\Classes\Chartjs\Chart;
 *     $chart->labels(['Jan', 'Feb', 'Mar'])->height(300);
 *     $chart->dataset('Users', 'line', [10, 20, 30])->color('#3490DC');
 *
 *     {!! $chart->container() !!}
 *     {!! $chart->script() !!}
 *
 * A chart is also plain data: [toArray()] (and therefore `json_encode($chart)`
 * and Inertia props) gives the library, id, type, labels, datasets and
 * resolved options, and [updatePayload()] gives the labels and datasets for
 * a live update of an already rendered chart.
 *
 * @implements Arrayable<string, mixed>
 *
 * @see DatasetClass
 * @see \ConsoleTVs\Charts\Classes\Chartjs\Chart
 */
class BaseChart implements Arrayable, JsonSerializable
{
    /**
     * JSON encoding flags used for every value printed inside a `<script>`.
     *
     * `JSON_HEX_TAG` turns `<` and `>` into `<`/`>`, so a label such as
     * `</script><script>alert(1)</script>` or `<!--` can never close or confuse
     * the surrounding script element. The quote, apostrophe and ampersand flags
     * additionally keep the output safe if it is ever moved into an HTML
     * attribute. The result is the same JavaScript value, only spelled
     * differently. Raw values ({@see rawObject()}) are not touched.
     *
     * @var int
     */
    protected const int SCRIPT_JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

    /**
     * The chart id, a random string of 25 distinct lowercase letters.
     *
     * It is assigned by the constructor and prefixes every JavaScript
     * identifier the views declare (`<id>_create`, `window.<id>`, ...) and the
     * HTML ids of the container and loader, so several charts can share one
     * page. A letters only id is always a valid identifier. You may overwrite
     * it with your own id (tests do, to get stable snapshots); it must then
     * contain only letters, digits and underscores and not start with a digit,
     * because it is printed unescaped inside JavaScript names.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Chartjs\Chart;
     *     $chart->id; // e.g. "qwhxtzmbnrkeyoasvdplcjgui"
     *     $chart->id = 'sales_chart';
     *     // the script now defines function sales_chart_create(data, labels)
     *
     * @var string
     */
    public string $id;

    /**
     * The datasets added with [dataset()], in insertion order.
     *
     * Each entry is an instance of the library dataset class (see
     * [$dataset]). [script()] refuses to render while this is empty, unless
     * the chart is loaded over API.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'line', [1, 2, 3]);
     *     count($chart->datasets); // 1
     *     $chart->datasets[0]->name; // "Users"
     *
     * @var array<int, DatasetClass>
     */
    public array $datasets = [];

    /**
     * The class [dataset()] instantiates, as a class name.
     *
     * Each library subclass redeclares it (publicly) with its own `Dataset`
     * class, so `dataset()` hands back an object with that library's fluent
     * helpers such as `color()`.
     *
     * @var class-string<DatasetClass>
     */
    protected string $dataset = DatasetClass::class;

    /**
     * The labels shared by all datasets (the x axis categories).
     *
     * Set it with [labels()]. Datasets shorter than the labels are padded with
     * zeros when formatted, see [DatasetClass::matchValues()].
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb']);
     *     $chart->labels; // ['Jan', 'Feb']
     *
     * @var array<int|string, mixed>
     */
    public array $labels = [];

    /**
     * Name of the Blade view that renders the HTML container.
     *
     * Empty on the base class; library subclasses set it to
     * `charts::<lib>.container` in their constructor. Change it with
     * [container()] to render the chart with your own (for example published)
     * view.
     *
     * Example:
     *
     *     $chart->container = 'charts::chartjs.container';
     *     $chart->container('my-charts.container'); // same effect, fluent
     *
     * @var string
     */
    public string $container = '';

    /**
     * The library options that end up in the chart constructor.
     *
     * Merged recursively by [options()], so library subclasses can ship
     * defaults that your own calls refine. Values may be [Raw] objects (see
     * [rawObject()]) to print JavaScript verbatim.
     *
     * Example:
     *
     *     $chart->options(['maintainAspectRatio' => false]);
     *     $chart->options['maintainAspectRatio']; // false
     *
     * @var array<string, mixed>
     */
    public array $options = [];

    /**
     * Names of the Chart.js plugins to register.
     *
     * Every name must also be a key of [$pluginsViews], whose view defines the
     * JavaScript variable with that name. Only the Chart.js script view reads
     * it.
     *
     * Example:
     *
     *     $chart->plugins(['myPlugin']);
     *     $chart->plugins; // ['myPlugin']
     *
     * @var array<int|string, mixed>
     */
    public array $plugins = [];

    /**
     * Maps a plugin name to the Blade view that declares it.
     *
     * The Chart.js script view includes `$pluginsViews[$name]` once for every
     * entry of [$plugins]; a plugin without a view makes rendering fail.
     *
     * Example:
     *
     *     $chart->pluginsViews['myPlugin'] = 'charts.plugins.my-plugin';
     *     $chart->plugins(['myPlugin']);
     *
     * @var array<string, string>
     */
    public array $pluginsViews = [];

    /**
     * Name of the Blade view that renders the `<script>` block.
     *
     * Empty on the base class; library subclasses set it to
     * `charts::<lib>.script` in their constructor. Change it with [script()].
     *
     * Example:
     *
     *     $chart->script = 'charts::chartjs.script';
     *     $chart->script('my-charts.script'); // same effect, fluent
     *
     * @var string
     */
    public string $script = '';

    /**
     * Chart type used for the whole chart, for example `bar` or `pie`.
     *
     * When empty, [formatType()] and the views fall back to the type of the
     * first dataset. Set it with [type()].
     *
     * Example:
     *
     *     $chart->type('doughnut');
     *     $chart->type; // "doughnut"
     *
     * @var string
     */
    public string $type = '';

    /**
     * URL the chart data is fetched from, or an empty string for inline data.
     *
     * Set by [load()]. A non empty value switches the views to API mode: the
     * datasets are not embedded, they are fetched in the browser instead.
     *
     * Example:
     *
     *     $chart->load('/charts/sales');
     *     $chart->api_url; // "/charts/sales"
     *
     * @var string
     */
    public string $api_url = '';

    /**
     * Whether the loading spinner is visible until the chart is drawn.
     *
     * The spinner element is always rendered; when this is false it only gets
     * `opacity: 0`. Set it with [loader()].
     *
     * Example:
     *
     *     $chart->loader(false);
     *     $chart->loader; // false
     *
     * @var bool
     */
    public bool $loader = true;

    /**
     * CSS color of the loading spinner.
     *
     * Printed into the `charts::loader` view. Set it with [loaderColor()].
     *
     * Example:
     *
     *     $chart->loaderColor('#3490DC');
     *     $chart->loaderColor; // "#3490DC"
     *
     * @var string
     */
    public string $loaderColor = '#22292F';

    /**
     * Height of the chart container: an integer number of pixels, or a CSS
     * size string such as `50vh`. Zero or null prints no height.
     *
     * Example:
     *
     *     $chart->height(250);
     *     $chart->height; // 250
     *
     * @var int|string|null
     */
    public int|string|null $height = 400;

    /**
     * Width of the chart container: an integer number of pixels, or a CSS
     * size string such as `100%`. Null (the default) lets the browser decide.
     *
     * Example:
     *
     *     $chart->width(600);
     *     $chart->width; // 600
     *
     * @var int|string|null
     */
    public int|string|null $width = null;

    /**
     * HTML attributes of the generated `<script>` tag, name => value.
     *
     * Rendered by [displayScriptAttributes()]. Use [setScriptAttribute()] to
     * add one, for example a CSP `nonce`.
     *
     * Example:
     *
     *     $chart->scriptAttributes; // ['type' => 'text/javascript']
     *     $chart->setScriptAttribute('nonce', $nonce);
     *
     * @var array<string, string>
     */
    public array $scriptAttributes = [
        'type' => 'text/javascript',
    ];

    /**
     * Pinned CDN script of every library, keyed by the lower case library name
     * [toArray()] reports. The major matches the one the views are written for,
     * so a front end that loads the URL gets a compatible build. Informational:
     * apps normally bundle the library themselves.
     */
    private const array LIBRARY_CDN = [
        'apexcharts' => 'https://cdn.jsdelivr.net/npm/apexcharts@8/dist/apexcharts.min.js',
        'billboard' => 'https://cdn.jsdelivr.net/npm/billboard.js@4/dist/billboard.pkgd.min.js',
        'chartjs' => 'https://cdn.jsdelivr.net/npm/chart.js@4/dist/chart.umd.min.js',
        'echarts' => 'https://cdn.jsdelivr.net/npm/echarts@6/dist/echarts.min.js',
        'frappe' => 'https://cdn.jsdelivr.net/npm/frappe-charts@2/dist/frappe-charts.umd.js',
        'fusioncharts' => 'https://cdn.jsdelivr.net/npm/fusioncharts@4/fusioncharts.js',
        'highcharts' => 'https://cdn.jsdelivr.net/npm/highcharts@13/highcharts.js',
        'lightweightcharts' => 'https://cdn.jsdelivr.net/npm/lightweight-charts@5/dist/lightweight-charts.standalone.production.js',
    ];

    /**
     * Alphabet the constructor draws the chart id from: the 26 lowercase
     * letters, so every id is a valid JavaScript identifier.
     */
    private const string CHART_LETTERS = 'abcdefghijklmnopqrstuvwxyz';

    /**
     * Creates an empty chart with a fresh random [$id].
     *
     * The id is 25 distinct letters taken from a shuffled alphabet, which is
     * unique enough to keep charts on one page apart (it is not a security
     * token). Library subclasses extend this constructor to set their view
     * names and default options.
     *
     * Example:
     *
     *     $chart = new \ConsoleTVs\Charts\Classes\Chartjs\Chart;
     *     strlen($chart->id); // 25
     */
    public function __construct()
    {
        $this->id = substr(str_shuffle(self::CHART_LETTERS), 1, 25);
    }

    /**
     * Sets the chart id, the value used for the container element id and for
     * every JavaScript global the script defines (`<id>_create`, `<id>_update`,
     * `window.<id>`, ...).
     *
     * The constructor draws a random id, so every `new` chart (for example on
     * each Livewire re-render) gets a different one. Set a fixed id whenever
     * something outside the rendered page must find the chart again: a
     * Livewire `charts:update` event addresses the chart by id, and an Inertia
     * prop keeps the same id across visits. The id is printed into JavaScript
     * identifiers, so it must be one: letters, digits, `_` and `$`, not
     * starting with a digit. Two charts on one page need different ids.
     *
     * Example:
     *
     *     $chart->id('sales_chart');
     *     $chart->id; // "sales_chart"
     *
     * @param string $id A valid JavaScript identifier, stable between renders.
     *
     * @return static
     *
     * @throws \InvalidArgumentException When the id is empty or not a valid JavaScript identifier.
     */
    public function id(string $id): static
    {
        if (preg_match('/^[A-Za-z_$][A-Za-z0-9_$]*$/', $id) !== 1) {
            throw new \InvalidArgumentException(
                "Invalid chart id \"{$id}\": use letters, digits, \"_\" and \"$\", and do not start with a digit."
            );
        }

        $this->id = $id;

        return $this;
    }

    /**
     * Adds a dataset to the chart and returns it, so library specific helpers
     * can be chained on the dataset instead of on the chart.
     *
     * The dataset is an instance of the library dataset class (see
     * [$dataset]). A Collection of values is converted to a plain array first.
     * Datasets keep the order they were added in; there is no limit.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'line', [10, 20, 30])->color('#3490DC')->fill(false);
     *     $chart->dataset('Orders', 'bar', collect([3, 2, 1]));
     *
     * @param string           $name The series name (legend entry).
     * @param string           $type The series type as the JS library names it, e.g. `line`, `bar`, `pie`.
     * @param array<int|string, mixed>|Collection<int|string, mixed> $data One value per label.
     *
     * @return DatasetClass The new dataset (a library subclass), not the chart.
     */
    public function dataset(string $name, string $type, array|Collection $data): DatasetClass
    {
        if ($data instanceof Collection) {
            $data = $data->toArray();
        }

        $dataset = new $this->dataset($name, $type, $data);

        array_push($this->datasets, $dataset);

        return $dataset;
    }

    /**
     * Sets the labels shared by every dataset, replacing any previous ones.
     *
     * A Collection is converted to a plain array. No validation is done: pass
     * one label per value.
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb', 'Mar']);
     *     $chart->labels($months->pluck('name'));
     *
     * @param array<int|string, mixed>|Collection<int|string, mixed> $labels
     *
     * @return static
     */
    public function labels(array|Collection $labels): static
    {
        if ($labels instanceof Collection) {
            $labels = $labels->toArray();
        }

        $this->labels = $labels;

        return $this;
    }

    /**
     * Sets the library options, merging them into the existing ones.
     *
     * By default the new options are merged with `array_replace_recursive()`,
     * so nested keys are refined one by one and the defaults the library
     * subclass ships survive. Lists are merged by index: a shorter list does
     * not remove the trailing entries of a longer one. Pass `$overwrite = true`
     * to replace everything instead (see also [reset()]).
     *
     * A Collection is converted to an array first. A non empty string `plugins`
     * key is then treated as JavaScript: its whitespace is collapsed and it is
     * wrapped in a [Raw], so it is printed unquoted. Never put untrusted input
     * there. Any other `plugins` value (an array, a [Raw]) is stored as given.
     *
     * Example:
     *
     *     $chart->options(['responsive' => true, 'scales' => ['yAxes' => [['stacked' => true]]]]);
     *     $chart->options(['onClick' => $chart->rawObject('function (e) { go(e); }')]);
     *     $chart->options([], true); // drop every option
     *
     * @param array<string, mixed>|Collection<string, mixed> $options   Library specific options, in that library's own naming.
     * @param bool             $overwrite Replace the options instead of merging into them.
     *
     * @return static
     *
     * @see rawObject()
     * @see reset()
     */
    public function options(array|Collection $options, bool $overwrite = false): static
    {
        if ($options instanceof Collection) {
            $options = $options->toArray();
        }

        if (isset($options['plugins']) && is_string($options['plugins']) && $options['plugins'] !== '') {
            $options['plugins'] = new Raw(trim(preg_replace('/\s\s+/', ' ', $options['plugins']) ?? $options['plugins']));
        }

        if ($overwrite) {
            $this->options = $options;
        } else {
            $this->options = array_replace_recursive($this->options, $options);
        }

        return $this;
    }

    /**
     * Sets the Chart.js plugins to register.
     *
     * Unlike [options()] the default is to replace the current list; pass
     * `$overwrite = false` to merge into it. Each name needs a matching entry
     * in [$pluginsViews]. Only the Chart.js views use plugins.
     *
     * Example:
     *
     *     $chart->pluginsViews['labels'] = 'charts.plugins.labels';
     *     $chart->plugins(['labels']);
     *
     * @param array<int, string>|Collection<int, string> $plugins   Plugin names, i.e. JavaScript variable names.
     * @param bool             $overwrite Replace the list (true, the default) or merge into it.
     *
     * @return static
     */
    public function plugins(array|Collection $plugins, bool $overwrite = true): static
    {
        if ($plugins instanceof Collection) {
            $plugins = $plugins->toArray();
        }
        if ($overwrite) {
            $this->plugins = $plugins;
        } else {
            $this->plugins = array_replace_recursive($this->plugins, $plugins);
        }

        return $this;
    }

    /**
     * Renders the HTML container, or sets the view that renders it.
     *
     * Called without an argument (null) it renders the current [$container]
     * view with the chart as `$chart` and returns the View object, which
     * prints itself when echoed. With a view name it only stores it and
     * returns the chart; an empty string is stored like any other name (and
     * fails later, when rendering). Print the result unescaped.
     *
     * Example:
     *
     *     {!! $chart->container() !!}
     *
     *     $chart->container('my-charts.container'); // use your own view
     *
     * @param string|null $container Blade view name, or null to render.
     *
     * @return \Illuminate\Contracts\View\View|static The rendered view when called
     *                                                without arguments, the chart otherwise.
     */
    public function container(?string $container = null): \Illuminate\Contracts\View\View|static
    {
        if ($container === null) {
            return View::make($this->container, ['chart' => $this]);
        }

        $this->container = $container;

        return $this;
    }

    /**
     * Renders the `<script>` block, or sets the view that renders it.
     *
     * Called without an argument (null) it renders the current [$script] view
     * with the chart as `$chart` and returns the View object. With a view name
     * it stores it and returns the chart. Print it unescaped, after the
     * library's own JavaScript is loaded.
     *
     * The "no datasets" guard only runs when rendering: the setter form works
     * on a chart that has neither datasets nor an [$api_url] yet.
     *
     * Example:
     *
     *     {!! $chart->script() !!}
     *
     * @param string|null $script Blade view name, or null to render.
     *
     * @return \Illuminate\Contracts\View\View|static The rendered view when called
     *                                                without arguments, the chart otherwise.
     *
     * @throws \Exception When there are no datasets and the chart is not loaded over API.
     */
    public function script(?string $script = null): \Illuminate\Contracts\View\View|static
    {
        if ($script !== null) {
            $this->script = $script;

            return $this;
        }

        if (count($this->datasets) === 0 && !$this->api_url) {
            throw new \Exception('No datasets provided, please provide at least one dataset to generate a chart');
        }

        return View::make($this->script, ['chart' => $this]);
    }

    /**
     * Sets the type of the whole chart, overriding the dataset types.
     *
     * Without it, [formatType()] and the views use the type of the first
     * dataset. The accepted names depend on the JavaScript library.
     *
     * Example:
     *
     *     $chart->type('doughnut');
     *
     * @param string $type
     *
     * @return static
     */
    public function type(string $type): static
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Sets the height of the chart container.
     *
     * An integer is a number of pixels; a string is a CSS size such as `50vh`
     * or `100%`. Strings are escaped for the place they are printed in (see
     * [formatContainerOptions()]), so they may come from untrusted input.
     *
     * Example:
     *
     *     $chart->height(300);
     *     $chart->height('50vh');
     *
     * @param int|string $height Pixels, or a CSS size; 0 or an empty string prints no height.
     *
     * @return static
     */
    public function height(int|string $height): static
    {
        $this->height = $height;

        return $this;
    }

    /**
     * Sets the width of the chart container.
     *
     * An integer is a number of pixels; a string is a CSS size such as `100%`.
     * Strings are escaped for the place they are printed in (see
     * [formatContainerOptions()]), so they may come from untrusted input.
     *
     * Example:
     *
     *     $chart->width(600);
     *     $chart->width('100%');
     *
     * @param int|string $width Pixels, or a CSS size; 0 or an empty string prints no width.
     *
     * @return static
     */
    public function width(int|string $width): static
    {
        $this->width = $width;

        return $this;
    }

    /**
     * Returns the chart type: [$type] if set, otherwise the type of the first
     * dataset.
     *
     * Throws when no type is set and there are no datasets, because there is
     * nothing to derive the type from; call [type()] or add a dataset first.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'line', [1]);
     *     $chart->formatType(); // "line"
     *     $chart->type('bar')->formatType(); // "bar"
     *
     * @return string
     *
     * @throws \LogicException When there is neither a chart type nor a dataset.
     */
    public function formatType(): string
    {
        if ($this->type !== '') {
            return $this->type;
        }

        if ($this->datasets === []) {
            throw new \LogicException('Cannot determine the chart type: call type() or add a dataset first.');
        }

        return $this->datasets[0]->type;
    }

    /**
     * Returns the labels as a script safe JSON array.
     *
     * Library subclasses may change the shape (Fusioncharts wraps each label
     * in an object). Uses [Json::encode()] with the script safe flags, so `<`,
     * `>`, `&` and quotes are written as `\uXXXX` escapes.
     *
     * Example:
     *
     *     $chart->labels(['Jan', 'Feb']);
     *     $chart->formatLabels(); // ["Jan","Feb"]
     *
     * @return string
     */
    public function formatLabels(): string
    {
        return Json::encode($this->exportLabels(), self::SCRIPT_JSON_FLAGS);
    }

    /**
     * Returns the labels in the shape the JavaScript library wants them, as
     * PHP data: [formatLabels()] encodes it for scripts and [updatePayload()]
     * and [toArray()] hand it out as plain data.
     *
     * The base implementation returns [$labels] as they are. A library whose
     * labels are not a plain list (FusionCharts wraps each in an object)
     * overrides this method, not [formatLabels()], so both outputs agree.
     *
     * @return array<int|string, mixed>
     */
    protected function exportLabels(): array
    {
        return $this->labels;
    }

    /**
     * Returns the options as a script safe JSON object.
     *
     * With `$strict = false` an empty option list gives an empty string, which
     * lets views omit the whole key; with `$strict = true` it gives `[]`. With
     * `$noBraces` the outermost brackets are cut off, so the result can be
     * spliced into an object literal next to other keys. Raw values are printed
     * verbatim.
     *
     * Some libraries add computed options (Echarts, Frappe and Highcharts do,
     * through [resolveOptions()]). They are added to a copy: [$options] is
     * never changed by formatting, so repeated calls give the same output.
     *
     * Example:
     *
     *     $chart->options(['responsive' => true]);
     *     $chart->formatOptions();        // {"responsive":true}
     *     $chart->formatOptions(false, true); // "responsive":true
     *
     * @param bool $strict   Print `[]` instead of an empty string when there are no options.
     * @param bool $noBraces Strip the first and last character (the braces).
     *
     * @return string
     */
    public function formatOptions(bool $strict = false, bool $noBraces = false): string
    {
        $resolved = $this->resolveOptions();

        if (!$strict && count($resolved) === 0) {
            return '';
        }

        $options = Json::encode($resolved, self::SCRIPT_JSON_FLAGS);

        return $noBraces ? substr($options, 1, -1) : $options;
    }

    /**
     * Returns the options exactly as [formatOptions()] prints them: the
     * stored [$options] plus whatever the library computes from the chart.
     *
     * The base implementation returns [$options] unchanged. Echarts, Frappe
     * and Highcharts override it to add the labels or the dataset colors the
     * JavaScript library wants inside its options. Overrides must work on a
     * copy and never assign to [$options], so formatting is pure: calling it
     * twice gives the same result and leaves the chart untouched.
     *
     * Example:
     *
     *     // Echarts\Chart::resolveOptions() adds xAxis.data without storing it:
     *     $chart->labels(['Jan'])->formatOptions();
     *     $chart->options['xAxis']; // ['show' => true]
     *
     * @return array<string, mixed> The options to encode.
     */
    protected function resolveOptions(): array
    {
        return $this->options;
    }

    /**
     * Returns the plugin list as JavaScript source such as `[myPlugin]`.
     *
     * Every `"` is stripped from the encoded output on purpose: plugin entries
     * are JavaScript identifiers (e.g. `['myPlugin']` becomes `[myPlugin]`),
     * not strings. Never pass untrusted input as a plugin entry. The `$strict`
     * and `$noBraces` flags behave as in [formatOptions()].
     *
     * Example:
     *
     *     $chart->plugins(['myPlugin', 'other']);
     *     $chart->formatPlugins(); // [myPlugin,other]
     *
     * @param bool $strict   Print `[]` instead of an empty string when there are no plugins.
     * @param bool $noBraces Strip the first and last character.
     *
     * @return string
     */
    public function formatPlugins(bool $strict = false, bool $noBraces = false): string
    {
        if (!$strict && count($this->plugins) === 0) {
            return '';
        }

        $plugins = str_replace('"', '', Json::encode($this->plugins, self::SCRIPT_JSON_FLAGS));

        return $noBraces ? substr($plugins, 1, -1) : $plugins;
    }

    /**
     * Wraps a string so it is printed as JavaScript instead of as a JSON
     * string. Useful for callbacks inside [options()] and dataset options.
     *
     * The value is never escaped: never build it from untrusted input.
     *
     * Example:
     *
     *     $chart->options([
     *         'onClick' => $chart->rawObject('function (e, items) { console.log(items); }'),
     *     ]);
     *
     * @param string $value JavaScript source, emitted verbatim.
     *
     * @return Raw
     *
     * @see Raw
     */
    public function rawObject(string $value): Raw
    {
        return new Raw($value);
    }

    /**
     * Removes every option, including the defaults the library set in its
     * constructor.
     *
     * Equivalent to `options([], true)`. Labels, datasets and the other
     * settings are untouched.
     *
     * Example:
     *
     *     $chart->reset();
     *     $chart->options; // []
     *
     * @return static
     */
    public function reset(): static
    {
        return $this->options([], true);
    }

    /**
     * Returns every dataset as a script safe JSON array.
     *
     * Each dataset is padded with zeros to the number of labels (see
     * [DatasetClass::matchValues()]) and converted by its own `format()`. The
     * padding happens on a copy, so the datasets you hold are never modified
     * and repeated calls give the same output. This is also what [api()]
     * returns.
     *
     * Example:
     *
     *     $chart->labels(['a', 'b'])->dataset('U', 'line', [1]);
     *     $chart->formatDatasets();
     *     // [{"borderWidth":2,"data":[1,0],"label":"U","type":"line"}] (Chart.js)
     *
     * @return string
     */
    public function formatDatasets(): string
    {
        return Json::encode($this->formattedDatasets(), self::SCRIPT_JSON_FLAGS);
    }

    /**
     * Returns every dataset as the PHP arrays [formatDatasets()] encodes.
     *
     * Each dataset is padded on a copy (the datasets you hold are never
     * modified) and converted by its own `format()`, so the values may still
     * contain [Raw] objects. It is the single source for [formatDatasets()]
     * (script output) and for [toArray()] / [updatePayload()] (plain data).
     *
     * @return array<int, array<string, mixed>> One formatted array per dataset, in insertion order.
     */
    protected function formattedDatasets(): array
    {
        return array_map(function (DatasetClass $dataset) {
            // Pad a copy so formatting never changes the dataset the caller holds.
            $copy = clone $dataset;
            $copy->matchValues(count($this->labels));

            return $copy->format($this->labels);
        }, $this->datasets);
    }

    /**
     * Returns the data a rendered chart needs to update itself in place: the
     * chart id, the labels and the library formatted datasets, as plain
     * decoded arrays.
     *
     * The labels and datasets match [apiWithLabels()] and the payload of the
     * `<id>_update(payload)` JavaScript function, so they can be sent to the
     * browser without re-rendering the chart. In a Livewire component:
     * `$this->dispatch('charts:update', ...$chart->updatePayload())`.
     * The script of every chart listens for the window `charts:update` event
     * and updates the chart whose id matches `detail.id`, which is why the
     * chart needs a stable [id()]. Datasets are padded to the number of
     * labels like in [formatDatasets()].
     *
     * Example:
     *
     *     $chart->id('sales')->labels(['Jan', 'Feb'])->dataset('Users', 'line', [1, 2]);
     *     $chart->updatePayload();
     *     // ['id' => 'sales', 'labels' => ['Jan', 'Feb'], 'datasets' => [['data' => [1, 2], 'label' => 'Users', ...]]]
     *
     * @return array{id: string, labels: array<int|string, mixed>, datasets: array<int, array<string, mixed>>}
     *
     * @throws \LogicException When a dataset contains a [Raw] value (JavaScript cannot travel as data).
     *
     * @see toArray()
     */
    public function updatePayload(): array
    {
        $labels = $this->exportLabels();
        $datasets = $this->formattedDatasets();
        $this->rejectRaw($labels, 'labels');
        $this->rejectRaw($datasets, 'datasets');

        return ['id' => $this->id, 'labels' => $labels, 'datasets' => $datasets];
    }

    /**
     * Returns the chart as plain data, for Inertia props, JSON APIs and any
     * front end that draws the chart itself.
     *
     * Keys: `library` (lower case library name, e.g. `chartjs`), `type` (the
     * chart type, or the first dataset's type when none is set, or `''`), then
     * the three of [updatePayload()]: `id`, `labels` (as the library wants
     * them) and `datasets` (library formatted), then `options` (resolved:
     * what the script passes to the library, including computed ones such as
     * the ECharts `xAxis.data`), `height`, `width` (as set, `null` when
     * unset) and `cdn` (a pinned URL of the library script). The API mode URL, the Chart.js `plugins` and the
     * ECharts `theme` are not part of it.
     *
     * [Raw] JavaScript (`rawObject()` callbacks, the string form of the
     * `plugins` option) cannot survive JSON, so it is rejected instead of
     * being silently dropped or turned into code the browser would have to
     * evaluate: a `LogicException` names the path of the first one. Set such
     * options in the front end component. An empty `options` encodes as `[]`
     * in JSON; treat it as `{}`.
     *
     * Example:
     *
     *     $chart = (new \ConsoleTVs\Charts\Classes\Chartjs\Chart)->id('sales');
     *     $chart->labels(['Jan'])->dataset('Users', 'line', [1]);
     *     $chart->toArray()['library']; // "chartjs"
     *     return Inertia::render('Dashboard', ['chart' => $chart]); // Arrayable
     *
     * @return array{library: string, type: string, id: string, labels: array<int|string, mixed>, datasets: array<int, array<string, mixed>>, options: array<array-key, mixed>, height: int|string|null, width: int|string|null, cdn: string}
     *
     * @throws \LogicException When the options or a dataset contain a [Raw] value.
     */
    public function toArray(): array
    {
        $library = '';
        // The library is the namespace segment of the first built-in `<Lib>\Chart` class in the hierarchy,
        // so an app class extending it (App\Charts\Sales) still reports its library.
        foreach ([static::class, ...class_parents($this)] as $class) {
            if (str_starts_with($class, __NAMESPACE__.'\\') && str_ends_with($class, '\\Chart')) {
                $library = strtolower(substr($class, strlen(__NAMESPACE__) + 1, -strlen('\\Chart')));
                break;
            }
        }

        $options = $this->resolveOptions();
        $this->rejectRaw($options, 'options');

        return [
            'library' => $library,
            'type' => $this->type !== '' ? $this->type : ($this->datasets[0]->type ?? ''),
            ...$this->updatePayload(),
            'options' => $options,
            'height' => $this->height,
            'width' => $this->width,
            'cdn' => self::LIBRARY_CDN[$library] ?? '',
        ];
    }

    /**
     * Returns [toArray()], so `json_encode($chart)` and `response()->json($chart)`
     * give the same plain structure.
     *
     * Before 8.0.0 `json_encode($chart)` dumped the public properties; see
     * `UPGRADE.md`.
     *
     * Example:
     *
     *     json_encode($chart); // {"library":"chartjs","id":"sales",...}
     *
     * @return array<string, mixed>
     *
     * @throws \LogicException When the options or a dataset contain a [Raw] value.
     */
    public function jsonSerialize(): array
    {
        return $this->toArray();
    }

    /**
     * Throws when the data contains [Raw] JavaScript at any depth.
     *
     * Raw values are source code, not data: in a Livewire event or an Inertia
     * prop they would reach the browser as a meaningless placeholder string,
     * so [toArray()] and [updatePayload()] refuse them instead.
     *
     * @param array<array-key, mixed> $data The labels, datasets or options to check.
     * @param string                  $path Where `$data` sits (`options`, `datasets.0`, ...), used to name the offender.
     *
     * @return void
     *
     * @throws \LogicException With the dotted path of the first [Raw] value found.
     */
    private function rejectRaw(array $data, string $path): void
    {
        foreach ($data as $key => $value) {
            if ($value instanceof Raw) {
                throw new \LogicException(
                    "The value at \"{$path}.{$key}\" is raw JavaScript, which cannot be sent as data. "
                    .'Remove it from the PHP chart and set it in the front end component instead.'
                );
            }
            if (is_array($value)) {
                $this->rejectRaw($value, "{$path}.{$key}");
            }
        }
    }

    /**
     * Encodes any value as a JavaScript literal that is safe to print inside a
     * `<script>` element, e.g. `var url = {!! $chart->jsonEncodeForScript($url) !!};`.
     *
     * Strings come back quoted and escaped (`<`, `>`, `&`, `'` and `"` are
     * written as `\uXXXX` escapes, slashes are left alone), so user controlled
     * text cannot break out of the string or of the script element. Arrays are
     * encoded like [formatOptions()] does and may contain [rawObject()] values,
     * which are emitted verbatim: never put untrusted input in a Raw value.
     *
     * Example:
     *
     *     $chart->jsonEncodeForScript('</script>'); // "</script>"
     *     $chart->jsonEncodeForScript(['a' => 1]);  // {"a":1}
     *
     * @param mixed $value Scalar, null, array or Raw value to encode.
     *
     * @return string The JSON text, never wrapped in HTML escaping.
     */
    public function jsonEncodeForScript(mixed $value): string
    {
        return Json::encode($value, self::SCRIPT_JSON_FLAGS | JSON_UNESCAPED_SLASHES);
    }

    /**
     * Switches the chart to API mode: the browser fetches its data from the
     * given URL instead of receiving it inline.
     *
     * The endpoint must return [api()] (datasets only) or [apiWithLabels()].
     * In this mode the chart may have no datasets at all, and the script
     * defines `<id>_refresh(url?)` to reload it later. The URL is printed as a
     * script safe JS string.
     *
     * Example:
     *
     *     $chart->load(route('charts.sales'));
     *
     * @param string $api_url Absolute or relative URL returning JSON.
     *
     * @return static
     */
    public function load(string $api_url): static
    {
        $this->api_url = $api_url;

        return $this;
    }

    /**
     * Shows or hides the loading spinner shown until the chart is drawn.
     *
     * Hiding only sets the spinner's opacity to 0, so the layout (the space it
     * takes) does not jump when the chart appears.
     *
     * Example:
     *
     *     $chart->loader(false);
     *
     * @param bool $loader
     *
     * @return static
     */
    public function loader(bool $loader): static
    {
        $this->loader = $loader;

        return $this;
    }

    /**
     * Sets the color of the loading spinner.
     *
     * Any CSS color is accepted; it is HTML escaped when printed.
     *
     * Example:
     *
     *     $chart->loaderColor('#3490DC');
     *
     * @param string $color
     *
     * @return static
     */
    public function loaderColor(string $color): static
    {
        $this->loaderColor = $color;

        return $this;
    }

    /**
     * Returns the datasets JSON for an API endpoint; an alias of
     * [formatDatasets()].
     *
     * Use it as the response of the URL passed to [load()]. See
     * [apiWithLabels()] to refresh the labels too.
     *
     * Example:
     *
     *     return response($chart->api(), 200, ['Content-Type' => 'application/json']);
     *
     * @return string The JSON text.
     */
    public function api(): string
    {
        return $this->formatDatasets();
    }

    /**
     * Returns the API payload that also carries the labels, as
     * `{"labels": [...], "datasets": ...}`.
     *
     * Return it from an endpoint used with [load()] when `<id>_refresh(url)`
     * must update the labels as well as the data. The datasets part is exactly
     * what [api()] returns and both parts use
     * the script safe flags. [api()] is unchanged and keeps working.
     *
     * Example:
     *
     *     return response($chart->apiWithLabels(), 200, ['Content-Type' => 'application/json']);
     *
     * @return string The JSON text.
     */
    public function apiWithLabels(): string
    {
        return '{"labels":'.$this->formatLabels().',"datasets":'.$this->formatDatasets().'}';
    }

    /**
     * Sets an HTML attribute on the chart's `<script>` tag, replacing the
     * attribute of the same name.
     *
     * The typical use is a Content Security Policy nonce. Names and values are
     * escaped by [displayScriptAttributes()], so they may come from untrusted
     * input.
     *
     * Example:
     *
     *     $chart->setScriptAttribute('nonce', $nonce);
     *     $chart->setScriptAttribute('defer', 'defer');
     *
     * @param string $key   Attribute name.
     * @param string $value Attribute value.
     *
     * @return static
     */
    public function setScriptAttribute(string $key, string $value): static
    {
        $this->scriptAttributes[$key] = $value;

        return $this;
    }

    /**
     * Returns the HTML attributes of the script tag, each one prefixed by a space.
     *
     * Keys and values are HTML-escaped, so they can come from untrusted input.
     * The string is meant to be printed unescaped:
     * `<script {!! $chart->displayScriptAttributes() !!}>`.
     *
     * Example:
     *
     *     $chart->setScriptAttribute('nonce', $nonce);
     *     $chart->displayScriptAttributes(); // ' type="text/javascript" nonce="..."'
     *
     * @return string
     */
    public function displayScriptAttributes(): string
    {
        $result = '';
        foreach ($this->scriptAttributes as $key => $value) {
            $result .= ' '.e($key).'="'.e($value).'"';
        }

        return $result;
    }

    /**
     * Formats the container size for the three places the views need it.
     *
     * `css` returns a ` style='height: 400px !important;' ` attribute, `html`
     * returns ` height='400' ` attributes, and `js` returns `height: 400, `
     * object keys. A zero or null size is left out. Integer sizes are printed
     * as numbers (`px` in css). String sizes such as `100%` or `50vh` are
     * accepted, but are escaped for their context because the public `height`
     * and `width` properties can be assigned anything: HTML escaped for css and
     * html output (css also drops `;`, `{`, `}` and `\`), and a script safe JS
     * string for js output.
     *
     * Example:
     *
     *     $chart->height(300)->width(600);
     *     $chart->formatContainerOptions('css'); // " style='height: 300px !important;width: 600px !important;' "
     *     $chart->formatContainerOptions('js');  // "height: 300, width: 600, "
     *
     * @param string $type       `css`, `js`, or anything else for html attributes.
     * @param bool   $maxIfNull  Use `100%` for an empty height or width instead of leaving it out.
     *
     * @return string
     */
    public function formatContainerOptions(string $type = 'css', bool $maxIfNull = false): string
    {
        $options = '';
        $height = ($maxIfNull && !$this->height) ? '100%' : $this->height;
        $width = ($maxIfNull && !$this->width) ? '100%' : $this->width;

        $escape = match ($type) {
            'js' => fn (int|string|null $size) => substr($this->jsonEncodeForScript((string) $size), 1, -1),
            'css' => fn (int|string|null $size) => e(preg_replace('/[;{}\\\\]/', '', (string) $size)),
            default => fn (int|string|null $size) => e((string) $size),
        };
        $height = is_int($height) ? $height : $escape($height);
        $width = is_int($width) ? $width : $escape($width);

        switch ($type) {
            case 'css':
                $options .= " style='";
                (!$height) ?: $options .= 'height: '.(is_int($height) ? "{$height}px" : $height).' !important;';
                (!$width) ?: $options .= 'width: '.(is_int($width) ? "{$width}px" : $width).' !important;';
                $options .= "' ";
                break;
            case 'js':
                if ($height) {
                    if (is_int($height)) {
                        $options .= "height: {$height}, ";
                    } else {
                        $options .= "height: '{$height}', ";
                    }
                }
                if ($width) {
                    if (is_int($width)) {
                        $options .= "width: {$width}, ";
                    } else {
                        $options .= "width: '{$width}', ";
                    }
                }
                break;
            default:
                (!$height) ?: $options .= " height='{$height}' ";
                (!$width) ?: $options .= " width='{$width}' ";
        }

        return $options;
    }
}
