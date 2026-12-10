<?php

declare(strict_types=1);

namespace App\Shared\Application\Contracts;

use App\Shared\Application\DTOs\CompanySettings;

interface CompanySettingsProvider
{
    public function current(): CompanySettings;
}
