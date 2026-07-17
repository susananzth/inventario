<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('combos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('sku')->unique();
            $table->decimal('price', 14, 2);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('combo_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('combo_id')->constrained('combos')->cascadeOnDelete();
            $table->foreignId('variant_id')->constrained('variants')->cascadeOnDelete();
            $table->decimal('quantity', 14, 4);
            $table->timestamps();
        });

        Schema::create('promotions', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->enum('discount_type', ['fixed', 'percent']);
            $table->decimal('discount_value', 14, 2);
            $table->dateTime('start_date');
            $table->dateTime('end_date');
            $table->boolean('is_stackable')->default(false);
            $table->json('conditions')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupons', function (Blueprint $table) {
            $table->id();
            $table->string('code')->unique();
            $table->enum('discount_type', ['fixed', 'percent']);
            $table->decimal('discount_value', 14, 2);
            $table->unsignedInteger('max_uses')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->decimal('min_cart_amount', 14, 2)->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('coupon_usages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupon_id')->constrained('coupons')->cascadeOnDelete();
            $table->foreignId('sale_id')->constrained('sales');
            $table->foreignId('user_id')->constrained('users');
            $table->timestamps();
        });

        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('combo_id')->nullable()->after('sale_id')->constrained('combos');
            // Make variant_id nullable since sale_item can be combo
            // However, SQLite drop foreign key / alter column is limited. 
            // Better to recreate the constraints or drop/add column IF it wasn't SQLite, but in Laravel 11/Schema it handles it mostly.
        });
        
        // Since Laravel >= 10 handles change() via Doctrine DBAL well or natively SQLite:
        Schema::table('sale_items', function (Blueprint $table) {
            $table->foreignId('variant_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('sale_items', function (Blueprint $table) {
            $table->dropForeign(['combo_id']);
            $table->dropColumn('combo_id');
        });

        Schema::dropIfExists('coupon_usages');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('promotions');
        Schema::dropIfExists('combo_items');
        Schema::dropIfExists('combos');
    }
};
