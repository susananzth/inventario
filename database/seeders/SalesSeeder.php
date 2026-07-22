<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class SalesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $branch = \App\Modules\Company\Domain\Models\Branch::first();
        
        if (!$branch) return;

        // Cajas Registradoras
        \App\Modules\Sales\Domain\Models\CashRegister::firstOrCreate([
            'branch_id' => $branch->id,
            'name' => 'Caja Principal (Efectivo y Tarjeta)',
        ]);
        
        \App\Modules\Sales\Domain\Models\CashRegister::firstOrCreate([
            'branch_id' => $branch->id,
            'name' => 'Caja Secundaria (Solo Efectivo)',
        ]);
    }
}
