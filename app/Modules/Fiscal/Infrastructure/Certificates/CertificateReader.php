<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Certificates;

use Greenter\XMLSecLibs\Certificate\X509Certificate;
use Greenter\XMLSecLibs\Certificate\X509ContentType;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Date;
use InvalidArgumentException;
use SensitiveParameter;
use Throwable;

/**
 * Convierte el certificado digital que sube el negocio (.pfx/.p12 con contraseña, o .pem con
 * la llave privada) al PEM que usa la firma, y lee su fecha de vencimiento.
 */
final class CertificateReader
{
    /**
     * @return array{pem: string, expires_at: Carbon, subject: string}
     *
     * @throws InvalidArgumentException con un mensaje para el usuario
     */
    public function read(#[SensitiveParameter] string $content, #[SensitiveParameter] ?string $password): array
    {
        $pem = str_contains($content, '-----BEGIN') ? $content : $this->fromPfx($content, (string) $password);

        if (! str_contains($pem, 'PRIVATE KEY-----')) {
            throw new InvalidArgumentException('El archivo no trae la llave privada: sube el .pfx o un .pem con la llave.');
        }

        $info = @openssl_x509_parse($pem);
        if ($info === false || ! isset($info['validTo_time_t'])) {
            throw new InvalidArgumentException('El archivo no es un certificado digital válido.');
        }

        $privateKey = @openssl_pkey_get_private($pem);
        if ($privateKey === false || ! @openssl_x509_check_private_key($pem, $privateKey)) {
            throw new InvalidArgumentException('La llave privada no corresponde al certificado.');
        }

        $expiresAt = Date::createFromTimestamp($info['validTo_time_t']);
        if ($expiresAt->isPast()) {
            throw new InvalidArgumentException('El certificado venció el '.$expiresAt->format('d/m/Y').'.');
        }

        return [
            'pem' => $pem,
            'expires_at' => $expiresAt,
            'subject' => (string) ($info['subject']['CN'] ?? $info['name'] ?? ''),
        ];
    }

    private function fromPfx(string $content, string $password): string
    {
        try {
            return (string) (new X509Certificate($content, $password))->export(X509ContentType::PEM);
        } catch (Throwable) {
            throw new InvalidArgumentException('No se pudo abrir el certificado: revisa la contraseña.');
        }
    }
}
