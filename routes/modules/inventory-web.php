<?php

use App\Modules\Inventory\Infrastructure\Http\Livewire\KardexReport;
use App\Modules\Inventory\Infrastructure\Http\Livewire\MovementForm;
use App\Modules\Inventory\Infrastructure\Http\Livewire\StockAlertsDashboard;
use App\Modules\Inventory\Infrastructure\Http\Livewire\EvaluationStockManager;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/inventory/kardex', KardexReport::class)->name('inventory.kardex');
    Route::get('/inventory/movements/create', MovementForm::class)->name('inventory.movements.create');
    Route::get('/inventory/alerts', StockAlertsDashboard::class)->name('inventory.alerts');
    Route::get('/inventory/evaluations', EvaluationStockManager::class)->name('inventory.evaluations');
});
