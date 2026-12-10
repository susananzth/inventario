<?php

declare(strict_types=1);

use App\Modules\Identity\Infrastructure\Http\Controllers\UiModeController;
use App\Modules\Identity\Infrastructure\Http\Livewire\ForgotPassword;
use App\Modules\Identity\Infrastructure\Http\Livewire\Login;
use App\Modules\Identity\Infrastructure\Http\Livewire\RegisterBusiness;
use App\Modules\Identity\Infrastructure\Http\Livewire\ResetPassword;
use App\Modules\Identity\Infrastructure\Http\Livewire\RoleForm;
use App\Modules\Identity\Infrastructure\Http\Livewire\RoleIndex;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
    Route::get('/register', RegisterBusiness::class)->name('register');
    Route::get('/forgot-password', ForgotPassword::class)->name('password.request');
    Route::get('/reset-password/{token}', ResetPassword::class)->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();

        return to_route('login');
    })->name('logout');

    Route::post('/ui-mode', UiModeController::class)->name('ui-mode');

    Route::get('/identity/roles', RoleIndex::class)->name('identity.roles');
    Route::get('/identity/roles/create', RoleForm::class)->name('identity.roles.create');
    Route::get('/identity/roles/{id}/edit', RoleForm::class)->name('identity.roles.edit');
});
