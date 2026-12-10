<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        $user = auth()->user();

        if ($user->isSimpleMode() && $user->hasPermissionTo('sales.pos.view')) {
            return to_route('sales.pos');
        }

        return to_route('identity.roles');
    }

    return to_route('login');
});

// Registrar rutas modulares
require __DIR__.'/modules/identity-web.php';
require __DIR__.'/modules/company-web.php';
require __DIR__.'/modules/catalog-web.php';
require __DIR__.'/modules/inventory-web.php';
require __DIR__.'/modules/sales-web.php';
require __DIR__.'/modules/promotions-web.php';
require __DIR__.'/modules/accounting-web.php';
require __DIR__.'/modules/fiscal-web.php';
