<?php

use App\Modules\Identity\Application\PermissionResolver;
use App\Shared\Application\Contracts\FiscalProviderInterface;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->beforeEach(function () {
        // La caché de permisos es estática y vive entre pruebas del mismo proceso; los ids
        // de usuario se repiten al reiniciar la base, así que se limpia en cada prueba.
        PermissionResolver::clearAllCache();

        $mock = Mockery::mock(FiscalProviderInterface::class);
        $mock->shouldReceive('emit')
            ->andReturn([
                'success' => true,
                'number' => 'B001-00001234',
            ])
            ->byDefault();

        $this->app->instance(FiscalProviderInterface::class, $mock);
    })
    ->in('Feature');

expect()->extend('toBeOne', fn () => $this->toBe(1));

function something()
{
    // ..
}
