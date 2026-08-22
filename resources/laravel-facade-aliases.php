<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Facade;

if (realpath((string) ($argv[0] ?? '')) === __FILE__) {
    exit(laramagoFacadeAliasesMain($argv));
}

/**
 * Print the application's facade alias map as JSON, so symbol stubs can be generated for the aliases the
 * project actually has rather than for a list baked into this package.
 *
 * Two sources, and both matter. `Facade::defaultAliases()` is what the installed framework ships, so it
 * tracks the Laravel version instead of drifting from it. `config('app.aliases')` is what the project adds
 * on top, which no bundled list can know: one real application merges nine of its own onto the framework's
 * forty-six.
 *
 * @param list<string> $argv
 */
function laramagoFacadeAliasesMain(array $argv): int
{
    $projectRoot = $argv[1] ?? null;

    if (! is_string($projectRoot) || ! is_dir($projectRoot)) {
        fwrite(STDERR, 'Laramago expected a project root.' . PHP_EOL);

        return 1;
    }

    if (! is_file($projectRoot . '/vendor/autoload.php') || ! is_file($projectRoot . '/bootstrap/app.php')) {
        fwrite(STDERR, 'Laramago could not find a Laravel application to read aliases from.' . PHP_EOL);

        return 1;
    }

    chdir($projectRoot);

    require $projectRoot . '/vendor/autoload.php';

    $app = require $projectRoot . '/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();

    $aliases = [];

    if (method_exists(Facade::class, 'defaultAliases')) {
        foreach (Facade::defaultAliases()->all() as $alias => $target) {
            if (is_string($alias) && is_string($target)) {
                $aliases[$alias] = ltrim($target, '\\');
            }
        }
    }

    /** @var mixed $configured */
    $configured = function_exists('config') ? config('app.aliases', []) : [];

    if ($configured instanceof \Illuminate\Support\Collection) {
        $configured = $configured->all();
    }

    if (is_array($configured)) {
        foreach ($configured as $alias => $target) {
            if (is_string($alias) && is_string($target)) {
                $aliases[$alias] = ltrim($target, '\\');
            }
        }
    }

    ksort($aliases);

    echo json_encode($aliases, JSON_THROW_ON_ERROR | JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), PHP_EOL;

    return 0;
}
