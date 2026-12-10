<?php

use App\Modules\Accounting\Infrastructure\Http\Livewire\AccountsIndex;
use App\Modules\Accounting\Infrastructure\Http\Livewire\SalesBookReport;
use App\Modules\Currency\Infrastructure\Http\Livewire\CurrenciesManage;
use App\Modules\Identity\Domain\Models\User;
use App\Modules\Promotions\Infrastructure\Http\Livewire\CouponsForm;
use App\Modules\Promotions\Infrastructure\Http\Livewire\CouponsIndex;
use App\Modules\Sales\Infrastructure\Http\Livewire\AccountsReceivableIndex;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

test('a user without permissions cannot open protected components', function (string $component) {
    $this->actingAs(User::factory()->create());

    Livewire::test($component)->assertForbidden();
})->with([
    'cuentas por cobrar' => AccountsReceivableIndex::class,
    'cupones' => CouponsIndex::class,
    'formulario de cupones' => CouponsForm::class,
    'divisas' => CurrenciesManage::class,
    'plan de cuentas' => AccountsIndex::class,
    'libro de ventas' => SalesBookReport::class,
]);
