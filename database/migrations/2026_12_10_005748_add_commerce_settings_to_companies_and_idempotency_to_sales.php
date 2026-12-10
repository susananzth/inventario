<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->decimal('tax_rate', 5, 4)->default(0.18);
            $table->boolean('prices_include_tax')->default(true);
            $table->boolean('allow_negative_stock')->default(true);
            $table->string('receipt_mode', 20)->default('on_request');
        });

        Schema::table('sales', function (Blueprint $table) {
            $table->string('idempotency_key', 64)->nullable()->unique();
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropUnique(['idempotency_key']);
            $table->dropColumn('idempotency_key');
        });

        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn(['tax_rate', 'prices_include_tax', 'allow_negative_stock', 'receipt_mode']);
        });
    }
};
