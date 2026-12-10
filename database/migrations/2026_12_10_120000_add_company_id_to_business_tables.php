<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Multiempresa: cada tabla de negocio raíz guarda su empresa. Las tablas de detalle
 * (ítems, pagos, pivotes) heredan la empresa de su padre y no la repiten.
 * Los datos existentes pasan a la primera empresa (o a una nueva si no hay ninguna).
 */
return new class extends Migration
{
    /** @var list<string> */
    private array $tables = [
        'users', 'roles',
        'units', 'categories', 'products', 'variants',
        'batches', 'inventory_movements', 'inventory_transfers', 'stock_alerts',
        'cash_registers', 'cash_register_sessions', 'sales', 'sale_returns', 'accounts_receivables',
        'combos', 'promotions', 'coupons',
        'exchange_rates', 'accounting_entries',
    ];

    /** @var array<string, list<string>> tabla => columnas que pasan a ser únicas por empresa */
    private array $uniques = [
        'variants' => ['sku', 'barcode', 'qr_code'],
        'combos' => ['sku'],
        'coupons' => ['code'],
        'branches' => ['code'],
        'roles' => ['slug'],
    ];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreignId('company_id')->nullable()->after('id')->constrained('companies')->cascadeOnDelete();
            });
        }

        $companyId = $this->companyForExistingData();

        foreach ($this->tables as $table) {
            if ($companyId !== null) {
                DB::table($table)->whereNull('company_id')->update(['company_id' => $companyId]);
            }

            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->foreignId('company_id')->nullable(false)->change();
            });
        }

        foreach ($this->uniques as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $blueprint->dropUnique([$column]);
                    $blueprint->unique(['company_id', $column]);
                }
            });
        }
    }

    public function down(): void
    {
        foreach ($this->uniques as $table => $columns) {
            Schema::table($table, function (Blueprint $blueprint) use ($columns) {
                foreach ($columns as $column) {
                    $blueprint->dropUnique(['company_id', $column]);
                    $blueprint->unique([$column]);
                }
            });
        }

        foreach (array_reverse($this->tables) as $table) {
            Schema::table($table, function (Blueprint $blueprint) {
                $blueprint->dropConstrainedForeignId('company_id');
            });
        }
    }

    private function companyForExistingData(): ?int
    {
        $hasData = collect($this->tables)->contains(fn (string $table) => DB::table($table)->exists());

        if (! $hasData) {
            return null;
        }

        $id = DB::table('companies')->orderBy('id')->value('id');

        return $id !== null ? (int) $id : (int) DB::table('companies')->insertGetId([
            'name' => 'Mi negocio',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
