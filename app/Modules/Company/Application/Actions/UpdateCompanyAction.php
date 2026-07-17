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

        if (!$company) {
            $company = new Company();
        }

        $company->fill([
            'name' => $data->name,
            'fiscal_number' => $data->fiscal_number,
            'base_currency' => $data->base_currency,
            'fiscal_regime' => $data->fiscal_regime,
        ]);

        $company->save();

        return $company;
    }
}
