<?php

declare(strict_types=1);

return [
    /*
     * single: autoinstalable, una sola empresa (se crea sola si no existe).
     * multi: hospedado, cada usuario trabaja dentro de su empresa.
     */
    'mode' => env('TENANCY_MODE', 'single'),

    /*
     * Permite que un negocio nuevo se registre solo en /register (solo en modo multi).
     */
    'registration' => (bool) env('TENANCY_REGISTRATION', false),
];
