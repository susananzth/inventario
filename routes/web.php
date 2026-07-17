<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    if (auth()->check()) {
        return redirect()->route('identity.roles');
    }
    return redirect()->route('login');
});

// Registrar rutas modulares
require __DIR__ . '/modules/identity-web.php';
