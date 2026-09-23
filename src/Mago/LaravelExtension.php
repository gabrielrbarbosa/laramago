<?php

declare(strict_types=1);

namespace Laramago\Mago;

use Mago\Sdk\Extension;

final class LaravelExtension
{
    public static function create(): Extension
    {
        return new Extension(
            identifier: 'laramago/laravel',
            name: 'Laramago Laravel support',
            version: '1.0.0',
            analyzerPlugins: [new LaravelPlugin()],
        );
    }
}
