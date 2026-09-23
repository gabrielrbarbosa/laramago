<?php

declare(strict_types=1);

namespace Laramago\Mago;

use Mago\Sdk\Analyzer\FunctionReturnTypeProvider;
use Mago\Sdk\Analyzer\FunctionTarget;
use Mago\Sdk\Analyzer\ReturnTypeProviderContext;
use Mago\Sdk\Analyzer\Type;
use Mago\Sdk\Analyzer\Type\ClassLikeStringType;
use Mago\Sdk\Analyzer\Type\ClassLikeStringVariant;
use Mago\Sdk\Analyzer\Type\ScalarType;
use Mago\Sdk\Analyzer\Type\StringLiteralKind;
use Mago\Sdk\Analyzer\Type\StringType;

final class ContainerReturnTypeProvider implements FunctionReturnTypeProvider
{
    public function getTargets(): array
    {
        return [FunctionTarget::exact('app'), FunctionTarget::exact('resolve')];
    }

    public function getReturnType(ReturnTypeProviderContext $context): ?Type
    {
        $argument = $context->invocation->getArgument(0, 'abstract');

        if ($argument?->type === null || $argument->unpacked || $argument->placeholder) {
            return null;
        }

        $classes = [];

        foreach ($argument->type->atomicTypes as $atomicType) {
            if (! $atomicType instanceof ScalarType) {
                return null;
            }

            if ($atomicType->refinement instanceof ClassLikeStringType && $atomicType->refinement->variant === ClassLikeStringVariant::Literal) {
                $class = $atomicType->refinement->literal;
            } elseif ($atomicType->refinement instanceof StringType && $atomicType->refinement->literalKind === StringLiteralKind::Value) {
                $class = $atomicType->refinement->literalValue;
            } else {
                return null;
            }

            if ($class === null || ! $context->codebase->classLikeExists(ltrim($class, '\\'))) {
                return null;
            }

            $classes[] = Type::namedObject(ltrim($class, '\\'));
        }

        if ($classes === []) {
            return null;
        }

        return count($classes) === 1 ? $classes[0] : Type::union($classes[0], $classes[1], ...array_slice($classes, 2));
    }
}
