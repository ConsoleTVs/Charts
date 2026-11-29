<?php

declare(strict_types=1);

namespace ConsoleTVs\Charts\Commands;

use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Input\InputArgument;

/**
 * The `make:chart` Artisan command: generates a chart class in `App\Charts`.
 *
 * It extends Laravel's [GeneratorCommand], so the name, namespace and file
 * handling are the framework's. The package only supplies the stub
 * (`stubs/chart.stub`), the default namespace and the `Library` placeholder
 * replacement. The library comes from the optional second argument or from
 * the `charts.default_library` config value, and is matched case
 * insensitively against the folders of `src/Classes`.
 *
 * Example:
 *
 *     php artisan make:chart SalesChart            # uses config('charts.default_library')
 *     php artisan make:chart SalesChart highcharts # app/Charts/SalesChart.php extending the Highcharts chart
 *
 * @see \ConsoleTVs\Charts\ChartsServiceProvider
 */
class ChartsCommand extends GeneratorCommand
{
    /**
     * The console command name, as typed after `php artisan`.
     *
     * The two arguments (`name` and the optional `library`) are declared in
     * [getArguments()]; Laravel builds the signature from the name and them.
     *
     * @var string
     */
    protected $name = 'make:chart';

    /**
     * The one line description shown by `php artisan list` and `--help`.
     *
     * @var string
     */
    protected $description = 'Creates a new chart';

    /**
     * The kind of class being generated; the generator uses it in its
     * messages, e.g. "Chart already exists." when the file is present.
     *
     * @var string
     */
    protected $type = 'Chart';

    /**
     * Returns the path of the stub the generator fills in: `stubs/chart.stub`
     * next to this class. The stub contains the `DummyNamespace`, `DummyClass`
     * and `Library` placeholders that Laravel and [buildClass()] replace.
     *
     * @return string Absolute path of the stub file.
     */
    protected function getStub(): string
    {
        return __DIR__.'/stubs/chart.stub';
    }

    /**
     * Execute the console command.
     *
     * Validates the library first, so an unknown one fails before anything is
     * written, then lets the generator create the file. The generator reports
     * (and returns false) when the file already exists; in that case no
     * success message is printed.
     *
     * Laravel documents the parent `handle()` as `bool|null`, but
     * `Illuminate\Console\Command::execute()` casts whatever `handle()` returns
     * to the process exit code, so returning an int is the supported way to
     * fail (`Command::fail()` throws instead of returning, which the tests of this command do not rely on).
     *
     * Example:
     *
     *     Artisan::call('make:chart', ['name' => 'SalesChart', 'library' => 'Echarts']);
     *     // creates app/Charts/SalesChart.php, exit code 0
     *
     * @return int Command::SUCCESS, or Command::FAILURE for an unknown
     *             library or when the chart already exists.
     */
    public function handle(): int // @phpstan-ignore method.childReturnType
    {
        $this->line('[Charts] Creating chart...');

        if ($this->resolveLibrary() === null) {
            $this->error('Unknown library "'.$this->requestedLibrary().'". '
                .'Available libraries: '.implode(', ', $this->libraries()).'.');

            return self::FAILURE;
        }

        if (parent::handle() === false) {
            return self::FAILURE;
        }

        $path = $this->getPath($this->qualifyClass($this->getNameInput()));

        $this->info("[Charts] Chart created! - Location: {$path}");

        return self::SUCCESS;
    }

    /**
     * Builds the class source: the parent generator fills the namespace and
     * class name, then the `Library` placeholder of the stub is replaced by
     * the resolved library folder name (for example `Chartjs`).
     *
     * `Library` is replaced everywhere in the file, so a chart class name
     * containing that word would be rewritten too.
     *
     * @param string $name Fully qualified class name being generated.
     *
     * @return string The PHP source of the new chart class.
     */
    protected function buildClass($name): string
    {
        return str_replace('Library', (string) $this->resolveLibrary(), parent::buildClass($name));
    }

    /**
     * Lists the available libraries: the folder names inside `src/Classes`,
     * which are also the namespace segments of the chart classes.
     *
     * @return array<int, string> For example `['Chartjs', 'Echarts', ...]`.
     */
    protected function libraries(): array
    {
        return array_map('basename', glob(__DIR__.'/../Classes/*', GLOB_ONLYDIR) ?: []);
    }

    /**
     * Returns the library the user asked for: the `library` argument, or the
     * `charts.default_library` config value when it is omitted. The value is
     * not validated here, see [resolveLibrary()].
     *
     * @return string The raw requested name; empty when neither is a string.
     */
    protected function requestedLibrary(): string
    {
        $library = $this->argument('library') ?: config('charts.default_library');

        return is_string($library) ? $library : '';
    }

    /**
     * Resolves the library argument, or the `charts.default_library` config
     * value when it is omitted, to the exact folder name of an available
     * library. The match is case-insensitive, so `ChartJS` and `chartjs` both
     * resolve to `Chartjs`.
     *
     * @return string|null The canonical library name, or null if it is unknown.
     */
    protected function resolveLibrary(): ?string
    {
        $library = strtolower($this->requestedLibrary());

        foreach ($this->libraries() as $name) {
            if (strtolower($name) === $library) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Returns the namespace new charts are generated in: `Charts` below the
     * application root namespace (`App\Charts`), so the file ends up in
     * `app/Charts`.
     *
     * @param string $rootNamespace The application root namespace, e.g. `App`.
     *
     * @return string
     */
    protected function getDefaultNamespace($rootNamespace): string
    {
        return $rootNamespace.'\Charts';
    }

    /**
     * Declares the command arguments: the required class `name` and the
     * optional `library`, which falls back to `charts.default_library`.
     *
     * @return array<int, array{0: string, 1: int, 2: string}> Symfony argument definitions, `[name, mode, description]`.
     */
    protected function getArguments(): array
    {
        return [
            ['name', InputArgument::REQUIRED, 'The name of the chart file'],

            ['library', InputArgument::OPTIONAL, 'Library of the chart'],
        ];
    }
}
