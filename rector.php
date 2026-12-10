<?php

declare(strict_types=1);

use Rector\Config\RectorConfig;
use RectorLaravel\Rector\Class_\FillablePropertyToFillableAttributeRector;
use RectorLaravel\Rector\Class_\ModelCastsPropertyToCastsMethodRector;
use RectorLaravel\Rector\Class_\TablePropertyToTableAttributeRector;
use RectorLaravel\Rector\Class_\WithoutIncrementingPropertyToWithoutIncrementingAttributeRector;
use RectorLaravel\Set\LaravelSetList;

// En CI corre en modo revisión (--dry-run): sugiere, no modifica.
return RectorConfig::configure()
    ->withPaths([
        __DIR__.'/app',
        __DIR__.'/database',
        __DIR__.'/routes',
        __DIR__.'/tests',
    ])
    ->withSkip([
        __DIR__.'/database/migrations',
        // Estilo de declaración de modelos: sin beneficio hoy, se evalúa al subir de versión.
        FillablePropertyToFillableAttributeRector::class,
        ModelCastsPropertyToCastsMethodRector::class,
        TablePropertyToTableAttributeRector::class,
        WithoutIncrementingPropertyToWithoutIncrementingAttributeRector::class,
    ])
    ->withCache(__DIR__.'/storage/framework/cache/rector')
    ->withPhpSets()
    ->withComposerBased(laravel: true)
    ->withSets([LaravelSetList::LARAVEL_CODE_QUALITY])
    ->withPreparedSets(deadCode: true, typeDeclarations: false, codeQuality: false);
