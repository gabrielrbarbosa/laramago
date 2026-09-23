<?php

declare(strict_types=1);

namespace Laramago\Mago;

use Mago\Sdk\Analyzer\Plugin;
use Mago\Sdk\Analyzer\PluginDefinition;
use Mago\Sdk\Analyzer\PluginRegistry;

final class LaravelPlugin implements Plugin
{
    public function getDefinition(): PluginDefinition
    {
        return new PluginDefinition(
            identifier: 'laramago/laravel',
            name: 'Laramago Laravel analyzer support',
            description: 'Resolves Laravel container helper calls for known class names.',
        );
    }

    public function register(PluginRegistry $registry): void
    {
        $registry->registerFunctionReturnTypeProvider(new ContainerReturnTypeProvider());
    }
}
