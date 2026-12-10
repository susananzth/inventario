<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Domain\Models;

use App\Shared\Infrastructure\Tenancy\BelongsToCompany;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Emisor y credenciales de la empresa. La clave SOL y el certificado se guardan cifrados
 * con APP_KEY y nunca se envían al navegador.
 *
 * @property bool $enabled
 * @property string $provider
 * @property string $environment
 * @property string|null $legal_name
 * @property string|null $trade_name
 * @property string|null $address
 * @property string|null $ubigeo
 * @property string|null $department
 * @property string|null $province
 * @property string|null $district
 * @property string|null $sol_user
 * @property string|null $sol_password
 * @property string|null $certificate
 * @property Carbon|null $certificate_expires_at
 * @property string|null $ose_url
 * @property string|null $ose_token
 */
#[Hidden(['sol_password', 'certificate', 'ose_token'])]
final class FiscalSetting extends Model
{
    use BelongsToCompany;

    public const string ENV_BETA = 'beta';

    public const string ENV_PRODUCTION = 'production';

    public const string PROVIDER_SUNAT_DIRECT = 'sunat_direct';

    public const string PROVIDER_NUBEFACT = 'nubefact';

    protected $fillable = [
        'enabled',
        'provider',
        'environment',
        'legal_name',
        'trade_name',
        'address',
        'ubigeo',
        'department',
        'province',
        'district',
        'sol_user',
        'sol_password',
        'certificate',
        'certificate_expires_at',
        'ose_url',
        'ose_token',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'sol_password' => 'encrypted',
        'certificate' => 'encrypted',
        'ose_token' => 'encrypted',
        'certificate_expires_at' => 'datetime',
    ];

    /** Configuración de la empresa activa (sin guardar si aún no existe). */
    public static function current(): self
    {
        return self::query()->first() ?? new self([
            'enabled' => false,
            'provider' => self::PROVIDER_SUNAT_DIRECT,
            'environment' => self::ENV_BETA,
        ]);
    }

    public function usesOse(): bool
    {
        return $this->provider === self::PROVIDER_NUBEFACT;
    }

    public function isProduction(): bool
    {
        return $this->environment === self::ENV_PRODUCTION;
    }
}
