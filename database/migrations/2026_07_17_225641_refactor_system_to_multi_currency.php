<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // inventory_movements
        Schema::table('inventory_movements', function (Blueprint $table) {
            $table->dropColumn('cost');
            $table->bigInteger('cost_amount')->default(0);
            $table->string('cost_currency', 3)->default('PEN');
        });

        // sales
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['subtotal', 'discount', 'tax_amount', 'total']);
            $table->bigInteger('subtotal_amount')->default(0);
            $table->string('subtotal_currency', 3)->default('PEN');
            $table->bigInteger('discount_amount')->default(0);
            $table->string('discount_currency', 3)->default('PEN');
            $table->bigInteger('tax_amount_value')->default(0); // Using _value to avoid conflict if any
            $table->string('tax_amount_currency', 3)->default('PEN');
            $table->bigInteger('total_amount')->default(0);
            $table->string('total_currency', 3)->default('PEN');
        });

        // sale_items
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropColumn(['unit_price', 'subtotal']);
            $table->bigInteger('unit_price_amount')->default(0);
            $table->string('unit_price_currency', 3)->default('PEN');
            $table->bigInteger('subtotal_amount')->default(0);
            $table->string('subtotal_currency', 3)->default('PEN');
        });

        // sale_payments
        Schema::table('sale_payments', function (Blueprint $table) {
            $table->dropColumn('amount');
            $table->bigInteger('amount_amount')->default(0);
            $table->string('amount_currency', 3)->default('PEN');
            $table->decimal('exchange_rate', 14, 6)->default(1.0);
        });

        // accounts_receivables
        Schema::table('accounts_receivables', function (Blueprint $table) {
            $table->dropColumn(['total_amount', 'paid_amount']);
            $table->bigInteger('total_amount_value')->default(0);
            $table->string('total_amount_currency', 3)->default('PEN');
            $table->bigInteger('paid_amount_value')->default(0);
            $table->string('paid_amount_currency', 3)->default('PEN');
        });

        // account_payments
        Schema::table('account_payments', function (Blueprint $table) {
            $table->dropColumn('amount');
            $table->bigInteger('amount_paid_value')->default(0);
            $table->string('amount_paid_currency', 3)->default('PEN');
            $table->decimal('exchange_rate', 14, 6)->default(1.0);
        });

        // sale_returns
        Schema::table('sale_returns', function (Blueprint $table) {
            $table->dropColumn('total_refunded');
            $table->bigInteger('total_refunded_amount')->default(0);
            $table->string('total_refunded_currency', 3)->default('PEN');
        });

        // combos
        Schema::table('combos', function (Blueprint $table) {
            $table->dropColumn('price');
            $table->bigInteger('price_amount')->default(0);
            $table->string('price_currency', 3)->default('PEN');
        });

        // coupons
        Schema::table('coupons', function (Blueprint $table) {
            $table->dropColumn(['discount_value', 'min_cart_amount']);
            $table->bigInteger('discount_amount')->default(0);
            $table->string('discount_currency', 3)->default('PEN');
            $table->decimal('discount_percentage', 5, 2)->nullable();
            $table->bigInteger('min_cart_amount_value')->default(0);
            $table->string('min_cart_amount_currency', 3)->default('PEN');
        });

        // promotions
        Schema::table('promotions', function (Blueprint $table) {
            $table->dropColumn('discount_value');
            $table->bigInteger('discount_amount')->default(0);
            $table->string('discount_currency', 3)->default('PEN');
            $table->decimal('discount_percentage', 5, 2)->nullable();
        });
    }

    public function down(): void
    {
        // It's MVP, down method would revert all of this to decimals
    }
};
