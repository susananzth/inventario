<?php

use App\Modules\Accounting\Infrastructure\Http\Livewire\AccountsIndex;
use App\Modules\Accounting\Infrastructure\Http\Livewire\PurchasesBookReport;
use App\Modules\Accounting\Infrastructure\Http\Livewire\SalesBookReport;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/accounting/accounts', AccountsIndex::class)->name('accounting.accounts');
    Route::get('/accounting/books/sales', SalesBookReport::class)->name('accounting.books.sales');
    Route::get('/accounting/books/purchases', PurchasesBookReport::class)->name('accounting.books.purchases');
});
