<?php

namespace ConsoleTVs\Charts\Commands;

use Illuminate\Console\GeneratorCommand;
use Symfony\Component\Console\Input\InputArgument;

class ChartsCommand extends GeneratorCommand
{
    /**
     * The console command name.
     *
     * @var string
     */
    protected $name = 'make:chart';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Creates a new chart';

    /**
     * The type of class being generated.
     *
     * @var string
     */
    protected $type = 'Chart';

    /**
     * Get the stub file for the generator.
     *
     * @return string
     */
    protected function getStub()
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
     * fail (`Command::fail()` does not exist in the oldest supported Laravel 11).
     *
     * @return int Command::SUCCESS, or Command::FAILURE for an unknown
     *             library or when the chart already exists.
     */
    public function handle() // @phpstan-ignore method.childReturnType
    {
        $this->line('[Charts] Creating chart...');

        if ($this->resolveLibrary() === null) {
            $this->error('Unknown library "'.($this->argument('library') ?: config('charts.default_library')).'". '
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
     * Build the class with the given name.
     *
     * @param string $name
     *
     * @return string
     */
    protected function buildClass($name)
    {
        return str_replace('Library', $this->resolveLibrary(), parent::buildClass($name));
    }

    /**
     * Lists the available libraries: the folder names inside `src/Classes`,
     * which are also the namespace segments of the chart classes.
     *
     * @return array<int, string> For example `['C3', 'Chartjs', ...]`.
     */
    protected function libraries(): array
    {
        return array_map('basename', glob(__DIR__.'/../Classes/*', GLOB_ONLYDIR));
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
        $library = strtolower((string) ($this->argument('library') ?: config('charts.default_library')));

        foreach ($this->libraries() as $name) {
            if (strtolower($name) === $library) {
                return $name;
            }
        }

        return null;
    }

    /**
     * Get the default namespace for the class.
     *
     * @param string $rootNamespace
     *
     * @return string
     */
    protected function getDefaultNamespace($rootNamespace)
    {
        return $rootNamespace.'\Charts';
    }

    /**
     * Get the console command arguments.
     *
     * @return array
     */
    protected function getArguments()
    {
        return [
            ['name', InputArgument::REQUIRED, 'The name of the chart file'],

            ['library', InputArgument::OPTIONAL, 'Library of the chart'],
        ];
    }
}
