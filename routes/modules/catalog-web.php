<?php

use App\Modules\Catalog\Infrastructure\Http\Livewire\CategoryForm;
use App\Modules\Catalog\Infrastructure\Http\Livewire\CategoryIndex;
use App\Modules\Catalog\Infrastructure\Http\Livewire\ProductForm;
use App\Modules\Catalog\Infrastructure\Http\Livewire\ProductImport;
use App\Modules\Catalog\Infrastructure\Http\Livewire\ProductIndex;
use App\Modules\Catalog\Infrastructure\Http\Livewire\StartWizard;
use App\Modules\Catalog\Infrastructure\Http\Livewire\UnitForm;
use App\Modules\Catalog\Infrastructure\Http\Livewire\UnitIndex;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    Route::get('/inicio', StartWizard::class)->name('start');

    // Unidades
    Route::get('/catalog/units', UnitIndex::class)->name('catalog.units');
    Route::get('/catalog/units/create', UnitForm::class)->name('catalog.units.create');
    Route::get('/catalog/units/{id}/edit', UnitForm::class)->name('catalog.units.edit');

    // Categorías
    Route::get('/catalog/categories', CategoryIndex::class)->name('catalog.categories');
    Route::get('/catalog/categories/create', CategoryForm::class)->name('catalog.categories.create');
    Route::get('/catalog/categories/{id}/edit', CategoryForm::class)->name('catalog.categories.edit');

    // Productos
    Route::get('/catalog/products', ProductIndex::class)->name('catalog.products');
    Route::get('/catalog/products/import', ProductImport::class)->name('catalog.products.import');
    Route::get('/catalog/products/create', ProductForm::class)->name('catalog.products.create');
    Route::get('/catalog/products/{id}/edit', ProductForm::class)->name('catalog.products.edit');
});
