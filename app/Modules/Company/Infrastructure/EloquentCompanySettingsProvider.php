<?php

declare(strict_types=1);

namespace App\Modules\Company\Infrastructure;

use App\Modules\Company\Domain\Models\Company;
use App\Shared\Application\Contracts\CompanySettingsProvider;
use App\Shared\Application\DTOs\CompanySettings;
use App\Shared\Infrastructure\Tenancy\TenantContext;

final class EloquentCompanySettingsProvider implements CompanySettingsProvider
{
    public function current(): CompanySettings
    {
        $companyId = resolve(TenantContext::class)->id();
        $company = $companyId !== null ? Company::query()->find($companyId) : null;

        if (! $company) {
            return new CompanySettings;
        }

        return new CompanySettings(
            currency: $company->base_currency,
            taxRate: (float) $company->tax_rate,
            pricesIncludeTax: (bool) $company->prices_include_tax,
            allowNegativeStock: (bool) $company->allow_negative_stock,
            receiptMode: $company->receipt_mode,
            fiscalNumber: $company->fiscal_number,
        );
    }
}
