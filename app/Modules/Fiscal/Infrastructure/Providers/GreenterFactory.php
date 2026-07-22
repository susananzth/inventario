<?php

declare(strict_types=1);

namespace App\Modules\Fiscal\Infrastructure\Providers;

use Greenter\See;
use Greenter\Ws\Services\ExtService;
use Greenter\Ws\Services\Defaults;

final class GreenterFactory
{
    public static function create(): See
    {
        $see = new See();
        
        // This is SUNAT BETA configuration
        // In real production, this reads from environment variables matching client's certificate keys.
        $see->setService(Defaults::CUFE_BETA);
        $see->setCertificate(file_get_contents(__DIR__.'/certificate_dummy.pem')); // Dummy cert reference
        $see->setCredentials('MODDATOS', 'MODDATOS'); // SUNAT Beta credentials
        
        return $see;
    }
}
