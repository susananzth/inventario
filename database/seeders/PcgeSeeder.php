<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class PcgeSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            // ACTIVOS
            ['code' => '10', 'name' => 'Efectivo y Equivalentes de Efectivo', 'type' => 'asset', 'is_group' => true],
            ['code' => '101', 'name' => 'Caja', 'type' => 'asset', 'is_group' => false],
            ['code' => '104', 'name' => 'Cuentas Corrientes en Instituciones Financieras', 'type' => 'asset', 'is_group' => false],
            ['code' => '12', 'name' => 'Cuentas por Cobrar Comerciales', 'type' => 'asset', 'is_group' => true],
            ['code' => '121', 'name' => 'Facturas, Boletas y Otros Comprobantes por Cobrar', 'type' => 'asset', 'is_group' => false],
            ['code' => '20', 'name' => 'Mercaderías', 'type' => 'asset', 'is_group' => true],
            ['code' => '201', 'name' => 'Mercaderías Manufacturadas', 'type' => 'asset', 'is_group' => false],

            // PASIVOS
            ['code' => '40', 'name' => 'Tributos y Aportes al Sistema de Pensiones por Pagar', 'type' => 'liability', 'is_group' => true],
            ['code' => '4011', 'name' => 'IGV', 'type' => 'liability', 'is_group' => false],
            ['code' => '42', 'name' => 'Cuentas por Pagar Comerciales - Terceros', 'type' => 'liability', 'is_group' => true],
            ['code' => '421', 'name' => 'Facturas, Boletas y Otros Comprobantes por Pagar', 'type' => 'liability', 'is_group' => false],

            // PATRIMONIO
            ['code' => '50', 'name' => 'Capital', 'type' => 'equity', 'is_group' => true],
            ['code' => '501', 'name' => 'Capital Social', 'type' => 'equity', 'is_group' => false],

            // GASTOS (Gastos por Naturaleza)
            ['code' => '60', 'name' => 'Compras', 'type' => 'expense', 'is_group' => true],
            ['code' => '601', 'name' => 'Mercaderías (Compras)', 'type' => 'expense', 'is_group' => false],
            ['code' => '65', 'name' => 'Otros Gastos de Gestión', 'type' => 'expense', 'is_group' => true],
            ['code' => '659', 'name' => 'Mermas y Pérdidas de Inventario', 'type' => 'expense', 'is_group' => false],
            ['code' => '69', 'name' => 'Costo de Ventas', 'type' => 'expense', 'is_group' => true],
            ['code' => '691', 'name' => 'Mercaderías (Costo)', 'type' => 'expense', 'is_group' => false],

            // INGRESOS
            ['code' => '70', 'name' => 'Ventas', 'type' => 'income', 'is_group' => true],
            ['code' => '701', 'name' => 'Mercaderías (Ventas)', 'type' => 'income', 'is_group' => false],
            ['code' => '74', 'name' => 'Descuentos, Rebajas y Bonificaciones Concedidos', 'type' => 'expense', 'is_group' => false], // Contrapartida de ingresos
            ['code' => '759', 'name' => 'Otros Ingresos de Gestión', 'type' => 'income', 'is_group' => false],
            ['code' => '772', 'name' => 'Ingresos Financieros: Intereses', 'type' => 'income', 'is_group' => false],
        ];

        foreach ($accounts as $acc) {
            DB::table('accounting_accounts')->insertOrIgnore(array_merge($acc, [
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]));
        }
    }
}
