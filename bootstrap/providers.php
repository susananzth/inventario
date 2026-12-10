<?php

use App\Modules\Accounting\Providers\AccountingServiceProvider;
use App\Modules\Fiscal\Providers\FiscalServiceProvider;
use App\Providers\AppServiceProvider;

return [
    AppServiceProvider::class,
    FiscalServiceProvider::class,
    AccountingServiceProvider::class,
];
