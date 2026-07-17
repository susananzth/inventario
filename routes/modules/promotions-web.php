<?php

use App\Modules\Promotions\Infrastructure\Http\Livewire\CombosManage;
use App\Modules\Promotions\Infrastructure\Http\Livewire\CouponsManage;
use App\Modules\Promotions\Infrastructure\Http\Livewire\PromotionsManage;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/promotions/combos', CombosManage::class)->name('promotions.combos');
    Route::get('/promotions/auto', PromotionsManage::class)->name('promotions.auto');
    Route::get('/promotions/coupons', CouponsManage::class)->name('promotions.coupons');
});
