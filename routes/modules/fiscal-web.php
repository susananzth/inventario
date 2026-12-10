<?php

use App\Modules\Fiscal\Infrastructure\Http\Controllers\FiscalFileController;
use App\Modules\Fiscal\Infrastructure\Http\Livewire\FiscalSettingsForm;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/fiscal/settings', FiscalSettingsForm::class)->name('fiscal.settings');
    Route::get('/fiscal/sales/{sale}/{file}', FiscalFileController::class)
        ->whereNumber('sale')->whereIn('file', ['xml', 'cdr'])
        ->name('fiscal.sale-file');
});
