<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Gateways;

use App\Modules\Fiscal\Application\DTOs\FiscalCredentials;
use Greenter\See;
use Greenter\Ws\Services\SunatEndpoints;
use RuntimeException;

final class GreenterFactory
{
    /**
     * Cliente de Greenter para la empresa. En producción exige clave SOL y certificado reales;
     * en beta usa el usuario público MODDATOS y el certificado de la empresa si lo cargó o, si
     * no, uno autofirmado (beta no valida quién emitió el certificado).
     *
     * @throws RuntimeException si faltan credenciales de producción
     */
    public static function create(FiscalCredentials $credentials): See
    {
        $see = new See;

        if ($credentials->production) {
            if (blank($credentials->solUser) || blank($credentials->solPassword) || blank($credentials->certificate)) {
                throw new RuntimeException('Para emitir en producción faltan el usuario SOL, la clave SOL o el certificado digital.');
            }

            $see->setService(SunatEndpoints::FE_PRODUCCION);
            $see->setCertificate($credentials->certificate);
            $see->setClaveSOL($credentials->ruc, $credentials->solUser, $credentials->solPassword);

            return $see;
        }

        $see->setService(SunatEndpoints::FE_BETA);
        $see->setCertificate($credentials->certificate ?? self::betaCertificate());
        $see->setClaveSOL($credentials->ruc, 'MODDATOS', 'moddatos');

        return $see;
    }

    /** Certificado autofirmado para beta: se genera una vez y se guarda fuera del repositorio. */
    private static function betaCertificate(): string
    {
        $path = storage_path('app/private/fiscal/beta-certificate.pem');

        if (is_readable($path)) {
            return (string) file_get_contents($path);
        }

        $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA]);
        $csr = openssl_csr_new(['commonName' => 'CERTIFICADO DE PRUEBA BETA SUNAT'], $key);
        $certificate = openssl_csr_sign($csr, null, $key, 3650);

        if ($key === false || $certificate === false) {
            throw new RuntimeException('No se pudo generar el certificado de prueba.');
        }

        openssl_x509_export($certificate, $certificatePem);
        openssl_pkey_export($key, $keyPem);

        // Si no se puede guardar (permisos), se usa solo para este envío.
        if ((is_dir(dirname($path)) || @mkdir(dirname($path), 0700, true))
            && @file_put_contents($path, $certificatePem.$keyPem, LOCK_EX) !== false) {
            @chmod($path, 0600);
        }

        return $certificatePem.$keyPem;
    }
}
