<?php

return [

    /*
    |--------------------------------------------------------------------------
    | SUNAT (Perú)
    |--------------------------------------------------------------------------
    |
    | "beta" usa el servicio de pruebas de SUNAT con las credenciales públicas
    | de demostración y un certificado ficticio. "production" exige las
    | credenciales SOL y el certificado reales; nunca se versionan.
    |
    */
    'sunat' => [
        'environment' => env('SUNAT_ENVIRONMENT', 'beta'),
        'sol_user' => env('SUNAT_SOL_USER'),
        'sol_password' => env('SUNAT_SOL_PASSWORD'),
        'certificate_path' => env('SUNAT_CERTIFICATE_PATH'),
    ],

];
