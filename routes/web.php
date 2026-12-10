<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('identity.roles');
    }

    return redirect()->route('login');
});

// Registrar rutas modulares
require __DIR__.'/modules/identity-web.php';
require __DIR__.'/modules/company-web.php';
require __DIR__.'/modules/catalog-web.php';
require __DIR__.'/modules/inventory-web.php';
require __DIR__.'/modules/sales-web.php';
require __DIR__.'/modules/promotions-web.php';
require __DIR__.'/modules/accounting-web.php';
