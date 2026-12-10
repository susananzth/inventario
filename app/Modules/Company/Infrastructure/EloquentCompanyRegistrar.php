<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure;

use App\Modules\Company\Domain\Models\Branch;
use App\Modules\Company\Domain\Models\Company;
use App\Shared\Application\Contracts\CompanyRegistrar;
use App\Shared\Application\DTOs\NewCompanyData;
use App\Shared\Application\DTOs\RegisteredCompany;

final class EloquentCompanyRegistrar implements CompanyRegistrar
{
    /** @var array<string, array{currency: string, tax_rate: string}> */
    private const array COUNTRY_DEFAULTS = [
        'PE' => ['currency' => 'PEN', 'tax_rate' => '0.1800'],
        'VE' => ['currency' => 'VES', 'tax_rate' => '0.1600'],
    ];

    public function register(NewCompanyData $data): RegisteredCompany
    {
        $defaults = self::COUNTRY_DEFAULTS[$data->country] ?? ['currency' => 'USD', 'tax_rate' => '0.0000'];

        $company = Company::query()->create([
            'name' => $data->name,
            'fiscal_number' => $data->fiscalNumber,
            'base_currency' => $defaults['currency'],
            'tax_rate' => $defaults['tax_rate'],
        ]);

        $branch = Branch::query()->create([
            'company_id' => $company->id,
            'name' => 'Principal',
            'is_active' => true,
        ]);

        return new RegisteredCompany($company->id, $branch->id);
    }
}
