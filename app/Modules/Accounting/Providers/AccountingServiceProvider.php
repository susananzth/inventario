<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Providers;

use App\Modules\Accounting\Application\Listeners\GenerateEntryFromAccountPaymentListener;
use App\Modules\Accounting\Application\Listeners\GenerateEntryFromDebitNoteListener;
use App\Modules\Accounting\Application\Listeners\GenerateEntryFromInventoryAdjustmentListener;
use App\Modules\Accounting\Application\Listeners\GenerateEntryFromSaleListener;
use App\Modules\Accounting\Application\Listeners\GenerateEntryFromSaleReturnListener;
use App\Modules\Accounting\Infrastructure\Http\Livewire\AccountsForm;
use App\Modules\Inventory\Domain\Events\InventoryMovementRegistered;
use App\Modules\Sales\Domain\Events\AccountPaymentRegistered;
use App\Modules\Sales\Domain\Events\SaleCreated;
use App\Modules\Sales\Domain\Events\SaleReturned;
use App\Shared\Domain\Events\DebitNoteRecorded;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

final class AccountingServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Livewire::component('accounting.accounts-form', AccountsForm::class);

        Event::listen(
            SaleCreated::class,
            GenerateEntryFromSaleListener::class,
        );

        Event::listen(
            SaleReturned::class,
            GenerateEntryFromSaleReturnListener::class,
        );

        Event::listen(
            InventoryMovementRegistered::class,
            GenerateEntryFromInventoryAdjustmentListener::class,
        );

        Event::listen(
            DebitNoteRecorded::class,
            GenerateEntryFromDebitNoteListener::class,
        );

        Event::listen(
            AccountPaymentRegistered::class,
            GenerateEntryFromAccountPaymentListener::class,
        );
    }
}
