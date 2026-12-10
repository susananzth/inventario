<?php

use App\Modules\Sales\Infrastructure\Http\Livewire\AccountsReceivableIndex;
use App\Modules\Sales\Infrastructure\Http\Livewire\PosTerminal;
use App\Modules\Sales\Infrastructure\Http\Livewire\RegistersManage;
use App\Modules\Sales\Infrastructure\Http\Livewire\SalesHistory;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/sales/registers', RegistersManage::class)->name('sales.registers');
    Route::get('/sales/pos', PosTerminal::class)->name('sales.pos');
    Route::get('/sales/history', SalesHistory::class)->name('sales.history');
    Route::get('/sales/accounts-receivable', AccountsReceivableIndex::class)->name('sales.credits');
});
