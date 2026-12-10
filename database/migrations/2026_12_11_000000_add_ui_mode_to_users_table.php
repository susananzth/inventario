<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // 'simple': menú de bodega (Vender, Productos, Stock, Caja, Reportes, Ajustes). 'advanced': menú completo.
            $table->string('ui_mode', 10)->default('simple')->after('role_id');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('ui_mode');
        });
    }
};
