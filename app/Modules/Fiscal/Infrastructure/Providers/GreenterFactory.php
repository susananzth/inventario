<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Providers;

use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;
use RuntimeException;

final class GreenterFactory
{
    /**
     * Crea el cliente de Greenter según `config('fiscal.sunat')`.
     *
     * En producción exige credenciales SOL y certificado reales; en beta usa
     * los datos públicos de demostración de SUNAT.
     *
     * @throws RuntimeException si falta configuración en producción
     */
    public static function create(): See
    {
        $config = config('fiscal.sunat');
        $see = new See;

        if ($config['environment'] === 'production') {
            $certificate = self::readCertificate($config['certificate_path'] ?? null);

            if (blank($config['sol_user']) || blank($config['sol_password'])) {
                throw new RuntimeException('Faltan SUNAT_SOL_USER y SUNAT_SOL_PASSWORD para emitir en producción.');
            }

            $see->setService(SunatEndpoints::FE_PRODUCCION);
            $see->setCertificate($certificate);
            $see->setCredentials($config['sol_user'], $config['sol_password']);

            return $see;
        }

        $see->setService(SunatEndpoints::FE_BETA);
        $see->setCertificate((string) file_get_contents(__DIR__.'/certificate_dummy.pem'));
        $see->setCredentials('MODDATOS', 'MODDATOS');

        return $see;
    }

    private static function readCertificate(?string $path): string
    {
        if (blank($path) || ! is_file($path) || ! is_readable($path)) {
            throw new RuntimeException('SUNAT_CERTIFICATE_PATH no apunta a un certificado legible.');
        }

        return (string) file_get_contents($path);
    }
}
