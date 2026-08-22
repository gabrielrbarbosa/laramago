<?php

declare(strict_types=1);

/**
 * A project that cannot be booted must still get facade alias stubs.
 *
 * Deriving the map from the application is what keeps it in step with the installed Laravel version, but a
 * static-analysis run has to work where booting is impossible - no `.env`, no database, a CI container with
 * only the source. When that happens the bundled list takes over, because a missing stub makes a bare
 * `Cache::get()` unresolvable rather than merely less precise.
 */
function testFacadeAliasesFallBackWhenTheApplicationCannotBoot(string $project, string $root): void
{
    require_once $root . '/src/Application.php';

    $application = new Laramago\Application();
    $method = new ReflectionMethod($application, 'laravelFacadeAliases');

    /** @var array<string, string> $aliases */
    $aliases = $method->invoke($application, $project);

    if ($aliases === []) {
        fail('facade alias derivation returned nothing for an unbootable project');
    }

    foreach (['Cache', 'Route', 'Str'] as $expected) {
        if (! array_key_exists($expected, $aliases)) {
            fail("facade alias fallback is missing {$expected}");
        }
    }

    if ($aliases['Cache'] !== 'Illuminate\\Support\\Facades\\Cache') {
        fail('facade alias fallback resolved Cache to ' . $aliases['Cache']);
    }
}

/**
 * The stub writer must consume whatever the derivation returns, not a list of its own.
 *
 * Guards the regression that would undo this change: reintroducing a literal in `prepareLaravelSymbolStubs`
 * would still pass the test above, because the fallback and the old literal are the same values.
 */
function testSymbolStubsComeFromTheDerivedAliasMap(string $project, string $root): void
{
    require_once $root . '/src/Application.php';

    $source = (string) file_get_contents($root . '/src/Concerns/BuildsLaravelModelOverlays.php');
    $stubWriter = strstr($source, 'private function prepareLaravelSymbolStubs');

    if (! is_string($stubWriter)) {
        fail('could not find prepareLaravelSymbolStubs to inspect');
    }

    if (! str_contains($stubWriter, '$this->laravelFacadeAliases($projectRoot)')) {
        fail('prepareLaravelSymbolStubs no longer asks for the derived alias map');
    }

    if (preg_match("/'[A-Za-z]+' => 'Illuminate/", (string) strstr($stubWriter, '$aliases'))) {
        fail('prepareLaravelSymbolStubs has a hardcoded alias literal again');
    }
}
