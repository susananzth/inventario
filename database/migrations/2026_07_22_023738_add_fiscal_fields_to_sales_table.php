<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->string('fiscal_document_type')->nullable()->after('status');
            $table->string('fiscal_document_number')->nullable()->after('fiscal_document_type');
            $table->string('fiscal_status')->default('pendiente_emision')->after('fiscal_document_number');
            $table->text('fiscal_errors')->nullable()->after('fiscal_status');
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['fiscal_document_type', 'fiscal_document_number', 'fiscal_status', 'fiscal_errors']);
        });
    }
};
