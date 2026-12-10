<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Facturación electrónica
    |--------------------------------------------------------------------------
    |
    | Emisor, entorno (beta o producción), clave SOL y certificado se configuran
    | por empresa en la pantalla de Facturación y se guardan cifrados con APP_KEY.
    | En beta se usa el usuario público MODDATOS de SUNAT y un certificado de
    | demostración: nada de lo que se envía ahí tiene valor tributario.
    |
    */

    // Zona horaria de la fecha de emisión que se informa a SUNAT.
    'timezone' => env('FISCAL_TIMEZONE', 'America/Lima'),

    // Monto en céntimos (S/ 700.00) desde el que una boleta debe identificar al cliente.
    'boleta_identity_threshold' => 70000,

    // Días que SUNAT da para dar de baja un comprobante; después se emite nota de crédito.
    'void_deadline_days' => 7,

    // Tamaño máximo del certificado digital que se puede subir (KB).
    'certificate_max_kb' => 64,

];
