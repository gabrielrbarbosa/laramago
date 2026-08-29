<?php

declare(strict_types=1);

/**
 * The runtime config carries the analyzer extension, and carries it last.
 *
 * TOML tables are positional: a key after a table header belongs to that table. An earlier version of this
 * block sat between two `[analyzer]` keys and silently moved `register-super-globals` into the extension host,
 * which is a changed analyzer setting that nothing would have reported. Both halves are asserted here.
 */
function testRuntimeConfigCarriesTheAnalyzerPlugin(string $project, string $root): void
{
    require_once $root . '/src/Application.php';

    $application = (new ReflectionClass(Laramago\Application::class))->newInstanceWithoutConstructor();
    $render = new ReflectionMethod(Laramago\Application::class, 'renderRuntimeConfig');
    $toml = (string) $render->invoke($application, '8.3.0', ['app'], [], []);

    $host = strpos($toml, '[extension-hosts.laramago]');

    if ($host === false) {
        fail('the runtime config declares no analyzer extension host');
    }

    if (! str_contains($toml, 'resources/laravel-analyzer-plugin.php')) {
        fail('the extension host does not point at the plugin script');
    }

    $analyzer = strpos($toml, '[analyzer]');

    if ($analyzer === false || $analyzer > $host) {
        fail('the analyzer table must come before the extension host');
    }

    if (! str_contains(substr($toml, $analyzer, $host - $analyzer), 'register-super-globals')) {
        fail('register-super-globals fell out of [analyzer] into the extension host block');
    }
}

/**
 * The plugin script exits quietly rather than failing the run it was meant to improve.
 *
 * Two ways it can find itself unusable: no autoloader beside it, and a Mago predating the plugin API. Both are
 * ordinary for a package that declares `^1.30` while the SDK arrived in 1.47, so neither may be an error.
 */
function testAnalyzerPluginStandsDownWhenItCannotRun(string $project, string $root): void
{
    $plugin = $root . '/resources/laravel-analyzer-plugin.php';
    $source = (string) file_get_contents($plugin);

    foreach (['MethodReturnTypeProvider', 'exit(0)'] as $needle) {
        if (! str_contains($source, $needle)) {
            fail('the plugin script lost its guard: ' . $needle);
        }
    }

    $descriptors = [1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open([PHP_BINARY, '-l', $plugin], $descriptors, $pipes);

    if (! is_resource($process)) {
        fail('could not lint the plugin script');
    }

    stream_get_contents($pipes[1]);
    stream_get_contents($pipes[2]);
    fclose($pipes[1]);
    fclose($pipes[2]);

    if (proc_close($process) !== 0) {
        fail('the plugin script does not parse');
    }
}
