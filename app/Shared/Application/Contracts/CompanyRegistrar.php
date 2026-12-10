<?php

declare(strict_types=1);

namespace App\Shared\Application\Contracts;

use App\Shared\Application\DTOs\NewCompanyData;
use App\Shared\Application\DTOs\RegisteredCompany;

/**
 * Crea una empresa con su sucursal principal. Lo implementa el módulo Company.
 */
interface CompanyRegistrar
{
    public function register(NewCompanyData $data): RegisteredCompany;
}
