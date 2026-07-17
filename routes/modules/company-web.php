<?php

use App\Modules\Company\Infrastructure\Http\Livewire\BranchAssignUsers;
use App\Modules\Company\Infrastructure\Http\Livewire\BranchForm;
use App\Modules\Company\Infrastructure\Http\Livewire\BranchIndex;
use App\Modules\Company\Infrastructure\Http\Livewire\Settings;
use Illuminate\Support\Facades\Route;

Route::middleware(['web', 'auth'])->group(function () {
    // Configuración de empresa
    Route::get('/company/settings', Settings::class)->name('company.settings');

    // Sucursales
    Route::get('/company/branches', BranchIndex::class)->name('company.branches');
    Route::get('/company/branches/create', BranchForm::class)->name('company.branches.create');
    Route::get('/company/branches/{id}/edit', BranchForm::class)->name('company.branches.edit');
    
    // Asignación - Normalmente esto viviría en el listado de usuarios, pero lo agrupamos aquí según el requerimiento.
    Route::get('/company/users/{userId}/branches', BranchAssignUsers::class)->name('company.users.branches.assign');
});
