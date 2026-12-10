<?php

declare(strict_types=1);

return [
    [
        'label' => 'Libro de Ventas',
        'route' => 'accounting.books.sales',
        'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"></path></svg>',
        'permission' => 'accounting.books.view',
        'group' => 'Contabilidad', 'order' => 80,
    ],
    [
        'label' => 'Libro de Compras',
        'route' => 'accounting.books.purchases',
        'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z"></path></svg>',
        'permission' => 'accounting.books.view',
        'group' => 'Contabilidad', 'order' => 81,
    ],
    [
        'label' => 'Plan de Cuentas',
        'route' => 'accounting.accounts',
        'icon' => '<svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 10h18M7 15h1m4 0h1m-7 4h12a3 3 0 003-3V8a3 3 0 00-3-3H6a3 3 0 00-3 3v8a3 3 0 003 3z"></path></svg>',
        'permission' => 'accounting.accounts.manage',
        'group' => 'Contabilidad', 'order' => 82,
    ],
];
