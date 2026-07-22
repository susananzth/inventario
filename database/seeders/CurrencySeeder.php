<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

final class CurrencySeeder extends Seeder
{
    public function run(): void
    {
        DB::table('currencies')->insertOrIgnore([
            ['code' => 'PEN', 'name' => 'Sol Peruano', 'symbol' => 'S/', 'is_base' => true, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'USD', 'name' => 'Dólar Estadounidense', 'symbol' => '$', 'is_base' => false, 'created_at' => now(), 'updated_at' => now()],
            ['code' => 'MXN', 'name' => 'Peso Mexicano', 'symbol' => '$', 'is_base' => false, 'created_at' => now(), 'updated_at' => now()],
        ]);
        
        DB::table('exchange_rates')->insertOrIgnore([
            ['from_currency' => 'USD', 'to_currency' => 'PEN', 'rate' => 3.75, 'effective_date' => now(), 'created_at' => now(), 'updated_at' => now()],
            ['from_currency' => 'MXN', 'to_currency' => 'PEN', 'rate' => 0.20, 'effective_date' => now(), 'created_at' => now(), 'updated_at' => now()],
        ]);
    }
}
