<?php

use App\Modules\Promotions\Infrastructure\Http\Livewire\CombosIndex;
use App\Modules\Promotions\Infrastructure\Http\Livewire\CombosForm;
use App\Modules\Promotions\Infrastructure\Http\Livewire\CouponsIndex;
use App\Modules\Promotions\Infrastructure\Http\Livewire\CouponsForm;
use App\Modules\Promotions\Infrastructure\Http\Livewire\PromotionsIndex;
use App\Modules\Promotions\Infrastructure\Http\Livewire\PromotionsForm;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/promotions/combos', CombosIndex::class)->name('promotions.combos');
    Route::get('/promotions/combos/create', CombosForm::class)->name('promotions.combos.create');
    Route::get('/promotions/combos/{id}/edit', CombosForm::class)->name('promotions.combos.edit');

    Route::get('/promotions/auto', PromotionsIndex::class)->name('promotions.auto');
    Route::get('/promotions/auto/create', PromotionsForm::class)->name('promotions.auto.create');
    Route::get('/promotions/auto/{id}/edit', PromotionsForm::class)->name('promotions.auto.edit');

    Route::get('/promotions/coupons', CouponsIndex::class)->name('promotions.coupons');
    Route::get('/promotions/coupons/create', CouponsForm::class)->name('promotions.coupons.create');
    Route::get('/promotions/coupons/{id}/edit', CouponsForm::class)->name('promotions.coupons.edit');
});
