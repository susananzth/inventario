<?php

use App\Modules\Fiscal\Application\Contracts\FiscalGateway;
use App\Modules\Fiscal\Application\DTOs\GatewayResult;
use App\Modules\Identity\Application\PermissionResolver;
use Tests\TestCase;

pest()->extend(TestCase::class)
    ->beforeEach(function () {
        // La caché de permisos es estática y vive entre pruebas del mismo proceso; los ids
        // de usuario se repiten al reiniciar la base, así que se limpia en cada prueba.
        PermissionResolver::clearAllCache();

        // Ninguna prueba habla con SUNAT: el envío se acepta salvo que la prueba diga otra cosa.
        $mock = Mockery::mock(FiscalGateway::class);
        $mock->shouldReceive('send')->andReturn(GatewayResult::accepted('<xml/>', base64_encode('cdr')))->byDefault();

        $this->app->instance(FiscalGateway::class, $mock);
    })
    ->in('Feature');

expect()->extend('toBeOne', fn () => $this->toBe(1));

function something()
{
    // ..
}
