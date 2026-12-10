<?php

declare(strict_types=1);

return [
    [
        'label' => 'Configuración',
        'route' => 'company.settings',
        'icon' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4" /></svg>',
        'permission' => 'company.settings.view',
        'group' => 'Administración', 'order' => 90, 'simple' => ['label' => 'Ajustes', 'order' => 6],
    ],
    [
        'label' => 'Sucursales',
        'route' => 'company.branches',
        'icon' => '<svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 14v3m4-3v3m4-3v3M3 21h18M3 10h18M3 7l9-4 9 4M4 10h16v11H4V10z" /></svg>',
        'permission' => 'company.branches.view',
        'group' => 'Administración', 'order' => 91,
    ],
];
