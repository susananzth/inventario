<?php

use App\Modules\Inventory\Infrastructure\Http\Livewire\KardexReport;
use App\Modules\Inventory\Infrastructure\Http\Livewire\MovementForm;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/inventory/kardex', KardexReport::class)->name('inventory.kardex');
    Route::get('/inventory/movements/create', MovementForm::class)->name('inventory.movements.create');
    Route::get('/inventory/alerts', \App\Modules\Inventory\Infrastructure\Http\Livewire\StockAlertsDashboard::class)->name('inventory.alerts');
});
