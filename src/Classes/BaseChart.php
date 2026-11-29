<?php

namespace ConsoleTVs\Charts\Classes;

use ConsoleTVs\Charts\Support\Json;
use ConsoleTVs\Charts\Support\Raw;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\View;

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
 * Every setter returns the chart, so calls chain. The only exceptions are
 * [dataset()], which returns the new dataset, and [container()] / [script()],
 * which return the rendered view when called without arguments.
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
 * @see DatasetClass
 * @see \ConsoleTVs\Charts\Classes\Chartjs\Chart
 */
class BaseChart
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
    protected const SCRIPT_JSON_FLAGS = JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP;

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
    public $id;

    /**
     * The datasets added with [dataset()], in insertion order.
     *
     * Each entry is an instance of the library dataset class (see
     * [$dataset]; every one of them has a `format()` method, which the base
     * [DatasetClass] lacks). [script()] refuses to render while this is empty, unless the
     * chart is loaded over API.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'line', [1, 2, 3]);
     *     count($chart->datasets); // 1
     *     $chart->datasets[0]->name; // "Users"
     *
     * @var array
     */
    public $datasets = [];

    /**
     * The class [dataset()] instantiates, as a class name.
     *
     * Each library subclass redeclares it (publicly) with its own `Dataset`
     * class, so `dataset()` hands back an object with that library's fluent
     * helpers such as `color()`.
     *
     * @var class-string<DatasetClass>
     */
    protected $dataset = DatasetClass::class;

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
     * @var array
     */
    public $labels = [];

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
    public $container = '';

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
     * @var array
     */
    public $options = [];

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
     * @var array<int, string>
     */
    public $plugins = [];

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
    public $pluginsViews = [];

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
    public $script = '';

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
    public $type = '';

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
    public $api_url = '';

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
    public $loader = true;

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
    public $loaderColor = '#22292F';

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
    public $height = 400;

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
    public $width = null;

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
    public $scriptAttributes = [
        'type' => 'text/javascript',
    ];

    /**
     * Alphabet the constructor draws the chart id from: the 26 lowercase
     * letters, so every id is a valid JavaScript identifier.
     *
     * @var string
     */
    private $chartLetters = 'abcdefghijklmnopqrstuvwxyz';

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
        $this->id = substr(str_shuffle(str_repeat($x = $this->chartLetters, ceil(25 / strlen($x)))), 1, 25);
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
     * @param array|Collection $data One value per label.
     *
     * @return DatasetClass The new dataset (a library subclass), not the chart.
     */
    public function dataset(string $name, string $type, $data)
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
     * @param array|Collection $labels
     *
     * @return static
     */
    public function labels($labels)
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
     * A string `plugins` key is treated as JavaScript: its whitespace is
     * collapsed and it is wrapped in a [Raw], so it is printed unquoted. Never
     * put untrusted input there. A Collection is converted to an array.
     *
     * Example:
     *
     *     $chart->options(['responsive' => true, 'scales' => ['yAxes' => [['stacked' => true]]]]);
     *     $chart->options(['onClick' => $chart->rawObject('function (e) { go(e); }')]);
     *     $chart->options([], true); // drop every option
     *
     * @param array|Collection $options   Library specific options, in that library's own naming.
     * @param bool             $overwrite Replace the options instead of merging into them.
     *
     * @return static
     *
     * @see rawObject()
     * @see reset()
     */
    public function options($options, bool $overwrite = false)
    {
        if (!empty($options['plugins'])) {
            $options['plugins'] = new Raw(trim(preg_replace('/\s\s+/', ' ', $options['plugins'])));
        }

        if ($options instanceof Collection) {
            $options = $options->toArray();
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
     * @param array|Collection $plugins   Plugin names, i.e. JavaScript variable names.
     * @param bool             $overwrite Replace the list (true, the default) or merge into it.
     *
     * @return static
     */
    public function plugins($plugins, bool $overwrite = true)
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
     * Called without an argument (or with an empty string) it renders the
     * current [$container] view with the chart as `$chart` and returns the
     * View object, which prints itself when echoed. With a view name it only
     * stores it and returns the chart. Print it unescaped.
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
    public function container(?string $container = null)
    {
        if (!$container) {
            return View::make($this->container, ['chart' => $this]);
        }

        $this->container = $container;

        return $this;
    }

    /**
     * Renders the `<script>` block, or sets the view that renders it.
     *
     * Called without an argument (or with an empty string) it renders the
     * current [$script] view with the chart as `$chart` and returns the View
     * object. With a view name it stores it and returns the chart. Print it
     * unescaped, after the library's own JavaScript is loaded.
     *
     * The guard runs before anything else, so even the setter form throws on a
     * chart that has neither datasets nor an [$api_url].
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
    public function script(?string $script = null)
    {
        if (count($this->datasets) == 0 && !$this->api_url) {
            throw new \Exception('No datasets provided, please provide at least one dataset to generate a chart');
        }

        if (!$script) {
            return View::make($this->script, ['chart' => $this]);
        }

        $this->script = $script;

        return $this;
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
    public function type(string $type)
    {
        $this->type = $type;

        return $this;
    }

    /**
     * Sets the height of the chart container.
     *
     * The type hint only accepts integers (pixels). To use a CSS size such as
     * `50vh`, assign the public [$height] property directly.
     *
     * Example:
     *
     *     $chart->height(300);
     *
     * @param int $height Pixels; 0 prints no height.
     *
     * @return static
     */
    public function height(int $height)
    {
        $this->height = $height;

        return $this;
    }

    /**
     * Sets the width of the chart container.
     *
     * The type hint only accepts integers (pixels). To use a CSS size such as
     * `100%`, assign the public [$width] property directly.
     *
     * Example:
     *
     *     $chart->width(600);
     *
     * @param int $width Pixels; 0 prints no width.
     *
     * @return static
     */
    public function width(int $width)
    {
        $this->width = $width;

        return $this;
    }

    /**
     * Returns the chart type: [$type] if set, otherwise the type of the first
     * dataset.
     *
     * Fails (PHP warning turned into an exception by Laravel) when no type is
     * set and there are no datasets, so call it only on a populated chart.
     *
     * Example:
     *
     *     $chart->dataset('Users', 'line', [1]);
     *     $chart->formatType(); // "line"
     *     $chart->type('bar')->formatType(); // "bar"
     *
     * @return string
     */
    public function formatType()
    {
        return $this->type ? $this->type : $this->datasets[0]->type;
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
    public function formatLabels()
    {
        return Json::encode($this->labels, self::SCRIPT_JSON_FLAGS);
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
     * Some libraries override this to add computed options first (Echarts,
     * Frappe and Highcharts do, and store them in [$options]).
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
    public function formatOptions(bool $strict = false, bool $noBraces = false)
    {
        if (!$strict && count($this->options) === 0) {
            return '';
        }

        $options = Json::encode($this->options, self::SCRIPT_JSON_FLAGS);

        return $noBraces ? substr($options, 1, -1) : $options;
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
    public function formatPlugins(bool $strict = false, bool $noBraces = false)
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
    public function rawObject(string $value)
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
    public function reset()
    {
        return $this->options([], true);
    }

    /**
     * Returns every dataset as a script safe JSON array.
     *
     * Each dataset is first padded with zeros to the number of labels (this
     * mutates the dataset, see [DatasetClass::matchValues()]) and then
     * converted by its own `format()`. C3 overrides this to return its `data`
     * object. This is also what [api()] returns.
     *
     * Example:
     *
     *     $chart->labels(['a', 'b'])->dataset('U', 'line', [1]);
     *     $chart->formatDatasets();
     *     // [{"borderWidth":2,"data":[1,0],"label":"U","type":"line"}] (Chart.js)
     *
     * @return string
     */
    public function formatDatasets()
    {
        return Json::encode(
            Collection::make($this->datasets)
                ->each(function ($dataset) {
                    $dataset->matchValues(count($this->labels));
                })
                ->map(function ($dataset) {
                    return $dataset->format($this->labels);
                })
                ->toArray(),
            self::SCRIPT_JSON_FLAGS
        );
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
    public function jsonEncodeForScript($value): string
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
    public function load(string $api_url)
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
    public function loader(bool $loader)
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
    public function loaderColor(string $color)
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
    public function api()
    {
        return $this->formatDatasets();
    }

    /**
     * Returns the API payload that also carries the labels, as
     * `{"labels": [...], "datasets": ...}`.
     *
     * Return it from an endpoint used with [load()] when `<id>_refresh(url)`
     * must update the labels as well as the data. The datasets part is exactly
     * what [api()] returns (for C3 that is its `data` object), and both parts use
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
    public function setScriptAttribute(string $key, string $value)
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
    public function formatContainerOptions(string $type = 'css', bool $maxIfNull = false)
    {
        $options = '';
        $height = ($maxIfNull && !$this->height) ? '100%' : $this->height;
        $width = ($maxIfNull && !$this->width) ? '100%' : $this->width;

        $escape = match ($type) {
            'js' => fn ($size) => substr($this->jsonEncodeForScript((string) $size), 1, -1),
            'css' => fn ($size) => e(preg_replace('/[;{}\\\\]/', '', (string) $size)),
            default => fn ($size) => e((string) $size),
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
