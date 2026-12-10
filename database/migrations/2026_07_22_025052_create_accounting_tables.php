<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_accounts', function (Blueprint $table) {
            $table->string('code', 20)->primary(); // e.g. 101, 1041, 12, 4011
            $table->string('name');
            $table->string('type', 20); // asset, liability, equity, income, expense
            $table->boolean('is_group')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('accounting_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('branch_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reference_type')->nullable(); // Sale, SaleReturn, Movement
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('description', 255);
            $table->date('entry_date');

            // Total debit and credit to ensure double-entry integrity
            $table->integer('total_debit_amount');
            $table->string('total_debit_currency', 3)->default('PEN');
            $table->integer('total_credit_amount');
            $table->string('total_credit_currency', 3)->default('PEN');

            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
        });

        Schema::create('accounting_entry_details', function (Blueprint $table) {
            $table->id();
            $table->foreignId('accounting_entry_id')->constrained()->cascadeOnDelete();
            $table->string('account_code', 20);
            $table->foreign('account_code')->references('code')->on('accounting_accounts')->restrictOnDelete();

            // "debit" or "credit" (cargo o abono)
            $table->string('type', 10);

            $table->integer('amount');
            $table->string('currency', 3)->default('PEN');

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_entry_details');
        Schema::dropIfExists('accounting_entries');
        Schema::dropIfExists('accounting_accounts');
    }
};
