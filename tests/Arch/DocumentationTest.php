<?php

/*
|--------------------------------------------------------------------------
| Documentation rules
|--------------------------------------------------------------------------
|
| Enforces the "Documentation rules" of AGENTS.md on everything under src/ by
| reflecting over every class and trait of the PSR-4 directory. The checks are
| deliberately mechanical (a heuristic, not a judge of quality):
|
|  1. Every class, trait, method, property and constant that the file itself
|     declares (private and protected included, trait members are checked in
|     the trait) has a docblock whose prose, meaning everything before the
|     first "Example:" line or @tag, has at least DOC_MIN_WORDS_TYPE words for
|     a class or trait and DOC_MIN_WORDS_MEMBER words for a member.
|  2. Every PUBLIC method and public property docblock contains an "Example:"
|     line followed by an indented code block, unless it is on
|     DOC_EXAMPLE_ALLOW_LIST.
|  3. Every @param names an existing parameter and every parameter has a
|     @param.
|
| A failure lists every offender at once, so one run is enough to fix a PR.
| The last test is a Pest arch rule that forbids debugging helpers in src/.
|
*/

/**
 * Minimum number of prose words in the docblock of a class or trait.
 *
 * "Prose" is the text before the first `Example:` line or `@tag`. About one
 * full sentence plus a reason: too long to be a restated name, short enough
 * to never force padding.
 */
const DOC_MIN_WORDS_TYPE = 20;

/**
 * Minimum number of prose words in the docblock of a method, property or
 * constant. See [DOC_MIN_WORDS_TYPE] for what counts as prose.
 */
const DOC_MIN_WORDS_MEMBER = 10;

/**
 * Members exempt from the "public members need an Example:" rule, as
 * `Class::member` strings (`Class::$property` for properties).
 *
 * Only add a truly trivial case here and say why in a comment next to the
 * entry. It is empty on purpose: even accessors such as `Raw::getId()` have
 * an example.
 *
 * @var array<int, string>
 */
const DOC_EXAMPLE_ALLOW_LIST = [];

/**
 * Lists every class and trait declared under src/ (the PSR-4 root of
 * `ConsoleTVs\Charts\`), sorted by name.
 *
 * Files whose name starts with a lowercase letter (`compat.php`, which only
 * registers aliases) hold no PSR-4 symbol and are skipped.
 *
 * @return array<int, class-string> Fully qualified names.
 */
function docsSourceTypes(): array
{
    $root = realpath(__DIR__.'/../../src');
    $types = [];

    $files = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS));
    foreach ($files as $file) {
        if ($file->getExtension() !== 'php' || !ctype_upper($file->getBasename()[0])) {
            continue;
        }

        $relative = substr($file->getPathname(), strlen($root) + 1, -4);
        $name = 'ConsoleTVs\\Charts\\'.str_replace('/', '\\', $relative);
        expect(class_exists($name) || trait_exists($name))->toBeTrue("{$name} must be a class or trait (PSR-4)");
        $types[] = $name;
    }
    sort($types);

    return $types;
}

/**
 * Returns the documentable symbols that a class or trait declares itself.
 *
 * Members that come from a parent class or from a used trait are left out,
 * because they are checked where they are declared.
 *
 * @param class-string $name
 *
 * @return array<int, array{label: string, doc: string|false, public: bool, reflection: ReflectionFunctionAbstract|ReflectionProperty|ReflectionClassConstant|ReflectionClass}>
 */
function docsSymbols(string $name): array
{
    $class = new ReflectionClass($name);
    $symbols = [['label' => $name, 'doc' => $class->getDocComment(), 'public' => false, 'reflection' => $class]];

    foreach ($class->getMethods() as $method) {
        if ($method->getDeclaringClass()->name === $name && $method->getFileName() === $class->getFileName()) {
            $symbols[] = ['label' => "{$name}::{$method->name}()", 'doc' => $method->getDocComment(), 'public' => $method->isPublic(), 'reflection' => $method];
        }
    }

    $traitProperties = [];
    foreach ($class->getTraits() as $trait) {
        $traitProperties += array_flip(array_map(fn ($p) => $p->name, $trait->getProperties()));
    }
    foreach ($class->getProperties() as $property) {
        if ($property->getDeclaringClass()->name === $name && !isset($traitProperties[$property->name])) {
            $symbols[] = ['label' => "{$name}::\${$property->name}", 'doc' => $property->getDocComment(), 'public' => $property->isPublic(), 'reflection' => $property];
        }
    }

    foreach ($class->getReflectionConstants() as $constant) {
        if ($constant->getDeclaringClass()->name === $name) {
            $symbols[] = ['label' => "{$name}::{$constant->name}", 'doc' => $constant->getDocComment(), 'public' => false, 'reflection' => $constant];
        }
    }

    return $symbols;
}

/**
 * Removes the comment decoration of a docblock and returns its lines.
 *
 * The leading `/**`, the closing star-slash and the ` * ` prefix of each line
 * are dropped, but indentation after the prefix is kept, so code blocks can
 * still be recognised.
 *
 * @return array<int, string>
 */
function docsLines(string $doc): array
{
    $doc = preg_replace(['#^\s*/\*\*#', '#\*/\s*$#'], '', $doc);

    return array_map(fn ($line) => preg_replace('#^\s*\*\s?#', '', rtrim($line)), explode("\n", $doc));
}

/**
 * Counts the words of the prose part of a docblock: the lines before the
 * first `Example:` line or `@tag`.
 */
function docsProseWords(string $doc): int
{
    $prose = [];
    foreach (docsLines($doc) as $line) {
        if (preg_match('/^(Example:|@\w+)/', $line)) {
            break;
        }
        $prose[] = $line;
    }

    return count(preg_split('/\s+/', trim(implode(' ', $prose)), -1, PREG_SPLIT_NO_EMPTY));
}

/**
 * Tells whether a docblock has an `Example:` line followed (after an
 * optional blank line) by an indented code block.
 */
function docsHasExample(string $doc): bool
{
    $lines = docsLines($doc);
    foreach ($lines as $i => $line) {
        if ($line !== 'Example:') {
            continue;
        }
        $next = $i + 1;
        while (($lines[$next] ?? null) === '') {
            $next++;
        }

        return preg_match('/^ {4}\S/', $lines[$next] ?? '') === 1;
    }

    return false;
}

/**
 * Returns the names given to the `@param` tags of a docblock, variadic and
 * by reference markers removed.
 *
 * @return array<int, string>
 */
function docsParamNames(string $doc): array
{
    $names = [];
    foreach (docsLines($doc) as $line) {
        if (preg_match('/^@param\b.*?(?:\.\.\.)?&?\$(\w+)/', $line, $match)) {
            $names[] = $match[1];
        }
    }

    return $names;
}

it('documents every class, trait, method, property and constant with enough prose', function () {
    $failures = [];
    foreach (docsSourceTypes() as $name) {
        foreach (docsSymbols($name) as $symbol) {
            if ($symbol['doc'] === false) {
                $failures[] = "{$symbol['label']} has no docblock";

                continue;
            }

            $isType = $symbol['reflection'] instanceof ReflectionClass;
            $min = $isType ? DOC_MIN_WORDS_TYPE : DOC_MIN_WORDS_MEMBER;
            $words = docsProseWords($symbol['doc']);
            if ($words < $min) {
                $failures[] = "{$symbol['label']} has {$words} words of prose, at least {$min} are required";
            }
        }
    }

    expect($failures)->toBe([], "Documentation violations:\n - ".implode("\n - ", $failures));
});

it('gives every public method and public property an Example:', function () {
    $failures = [];
    foreach (docsSourceTypes() as $name) {
        foreach (docsSymbols($name) as $symbol) {
            if (!$symbol['public'] || $symbol['doc'] === false || in_array($symbol['label'], DOC_EXAMPLE_ALLOW_LIST, true)) {
                continue;
            }

            if (!docsHasExample($symbol['doc'])) {
                $failures[] = "{$symbol['label']} has no \"Example:\" line followed by an indented code block";
            }
        }
    }

    expect($failures)->toBe([], "Documentation violations:\n - ".implode("\n - ", $failures));
});

it('keeps @param tags and parameters in sync', function () {
    $failures = [];
    foreach (docsSourceTypes() as $name) {
        foreach (docsSymbols($name) as $symbol) {
            if (!$symbol['reflection'] instanceof ReflectionFunctionAbstract || $symbol['doc'] === false) {
                continue;
            }

            $documented = docsParamNames($symbol['doc']);
            $actual = array_map(fn ($parameter) => $parameter->name, $symbol['reflection']->getParameters());

            foreach (array_diff($documented, $actual) as $unknown) {
                $failures[] = "{$symbol['label']} documents unknown parameter \${$unknown}";
            }
            foreach (array_diff($actual, $documented) as $missing) {
                $failures[] = "{$symbol['label']} does not document parameter \${$missing}";
            }
        }
    }

    expect($failures)->toBe([], "Documentation violations:\n - ".implode("\n - ", $failures));
});

it('has a working documentation scan', function () {
    // Guards the guard: an empty scan would make the rules above pass silently.
    expect(docsSourceTypes())->toContain('ConsoleTVs\Charts\Classes\BaseChart', 'ConsoleTVs\Charts\Features\Chartjs\Chart')
        ->and(docsProseWords("/**\n * One two three.\n *\n * Example:\n *\n *     four five\n */"))->toBe(3)
        ->and(docsHasExample("/**\n * Text.\n *\n * Example:\n *\n *     \$a->b();\n */"))->toBeTrue()
        ->and(docsHasExample("/**\n * Text.\n *\n * Example: none\n */"))->toBeFalse()
        ->and(docsParamNames("/**\n * @param array<string, int> \$a Text.\n * @param string ...\$rest\n */"))->toBe(['a', 'rest']);
});

arch('the package does not leave debugging helpers behind')
    ->expect('ConsoleTVs\Charts')
    ->not->toUse(['dd', 'dump', 'var_dump', 'ray'])
    ->ignoring('ConsoleTVs\Charts\Tests');
