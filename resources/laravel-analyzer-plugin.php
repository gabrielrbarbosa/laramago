<?php

declare(strict_types=1);

/*
 * A Mago analyzer extension supplying the return types Laravel's own signatures cannot express.
 *
 * `Application::environment()` is declared `string|bool` because it is two functions sharing a name: with no
 * arguments it returns the environment, with any it answers a question about it. Every caller knows which it
 * meant; the signature cannot say. PHPStan users get this from larastan's
 * `AppEnvironmentReturnTypeExtension`, and without an equivalent every `if (app()->environment('local'))`
 * reads as `bool|string` and any rule wanting a boolean condition reports it.
 *
 * Mago exposes the same extension point through `MethodReturnTypeProvider`, so this is that extension, ported.
 * Registered as an `[extension-hosts]` entry in the generated `mago.toml`.
 */

$autoload = null;
foreach ([__DIR__ . '/../vendor/autoload.php', __DIR__ . '/../../../autoload.php'] as $candidate) {
    if (is_file($candidate)) {
        $autoload = $candidate;

        break;
    }
}

if ($autoload === null) {
    exit(0);
}

require_once $autoload;

// Mago exposed the analyzer SDK in 1.47. Older installs satisfy laramago's constraint and have no plugin API,
// and a worker that cannot start would fail the analysis it was meant to improve, so it stands down instead.
if (! interface_exists(\Mago\Sdk\Analyzer\MethodReturnTypeProvider::class)) {
    exit(0);
}

use Mago\Sdk\Analyzer\MethodReturnTypeProvider;
use Mago\Sdk\Analyzer\MethodTarget;
use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;
use Mago\Sdk\Analyzer\ReturnTypeProviderContext;
use Mago\Sdk\Analyzer\Type;
use Mago\Sdk\Extension;
use Mago\Sdk\Worker;

final class LaramagoEnvironmentReturnType implements MethodReturnTypeProvider
{
    /**
     * Every route the same method is reached by: the container, its contract, and the facade. A facade call is
     * a static call, which `MethodTarget` covers as well — verified against all four call shapes rather than
     * assumed from the interface name.
     */
    public function getTargets(): array
    {
        return [
            MethodTarget::exact('Illuminate\\Foundation\\Application', 'environment'),
            MethodTarget::exact('Illuminate\\Contracts\\Foundation\\Application', 'environment'),
            MethodTarget::exact('Illuminate\\Support\\Facades\\App', 'environment'),
        ];
    }

    public function getReturnType(ReturnTypeProviderContext $context): ?Type
    {
        return $context->invocation->arguments === [] ? Type::string() : Type::bool();
    }
}

final class LaramagoAnalyzerPlugin implements Plugin
{
    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition(
            identifier: 'laramago/laravel',
            name: 'Laramago',
            description: 'Return types Laravel signatures cannot express.',
        );
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerMethodReturnTypeProvider(new LaramagoEnvironmentReturnType());
    }
}

(new Worker(new Extension(
    'laramago/laravel',
    'laramago',
    '0.1.0',
    analyzerPlugins: [new LaramagoAnalyzerPlugin()],
)))->run();
