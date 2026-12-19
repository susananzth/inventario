<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** Cuentas de ingreso que usan las notas de débito (intereses y otros ingresos). */
return new class extends Migration
{
    private const array ACCOUNTS = [
        '759' => 'Otros Ingresos de Gestión',
        '772' => 'Ingresos Financieros: Intereses',
    ];

    public function up(): void
    {
        foreach (self::ACCOUNTS as $code => $name) {
            DB::table('accounting_accounts')->insertOrIgnore([
                'code' => $code, 'name' => $name, 'type' => 'income', 'is_group' => false,
                'is_active' => true, 'created_at' => now(), 'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // Solo se quitan si ningún asiento las usa.
        foreach (array_keys(self::ACCOUNTS) as $code) {
            if (! DB::table('accounting_entry_details')->where('account_code', $code)->exists()) {
                DB::table('accounting_accounts')->where('code', $code)->delete();
            }
        }
    }
};
