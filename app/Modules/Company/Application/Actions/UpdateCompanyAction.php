<?php

declare(strict_types=1);

namespace App\Modules\Company\Application\Actions;

use App\Modules\Company\Application\DTOs\CompanyData;
use App\Modules\Company\Domain\Models\Company;

final class UpdateCompanyAction
{
    public function execute(CompanyData $data): Company
    {
        $company = Company::first();

        if (! $company) {
            $company = new Company;
        }

        $company->fill([
            'name' => $data->name,
            'fiscal_number' => $data->fiscal_number,
            'base_currency' => $data->base_currency,
            'fiscal_regime' => $data->fiscal_regime,
            'tax_rate' => $data->tax_rate,
            'prices_include_tax' => $data->prices_include_tax,
            'allow_negative_stock' => $data->allow_negative_stock,
            'receipt_mode' => $data->receipt_mode,
        ]);

        $company->save();

        return $company;
    }
}
