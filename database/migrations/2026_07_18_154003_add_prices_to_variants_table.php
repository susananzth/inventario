<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('variants', function (Blueprint $table) {
            $table->bigInteger('cost_amount')->default(0)->after('qr_code');
            $table->string('cost_currency', 3)->default('USD')->after('cost_amount');
            $table->bigInteger('price_amount')->default(0)->after('cost_currency');
            $table->string('price_currency', 3)->default('USD')->after('price_amount');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('variants', function (Blueprint $table) {
            $table->dropColumn(['cost_amount', 'cost_currency', 'price_amount', 'price_currency']);
        });
    }
};
