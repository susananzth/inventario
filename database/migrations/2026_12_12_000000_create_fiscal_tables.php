<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Datos del emisor y credenciales de cada empresa. Clave SOL y certificado van cifrados.
        Schema::create('fiscal_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->unique()->constrained('companies')->cascadeOnDelete();
            $table->boolean('enabled')->default(false);
            $table->string('provider', 30)->default('sunat_direct');
            $table->string('environment', 20)->default('beta');
            $table->string('legal_name')->nullable();
            $table->string('trade_name')->nullable();
            $table->string('address')->nullable();
            $table->string('ubigeo', 6)->nullable();
            $table->string('department', 60)->nullable();
            $table->string('province', 60)->nullable();
            $table->string('district', 60)->nullable();
            $table->string('sol_user', 30)->nullable();
            $table->text('sol_password')->nullable();
            $table->text('certificate')->nullable();
            $table->timestamp('certificate_expires_at')->nullable();
            $table->timestamps();
        });

        // Series por tipo de comprobante; branch_id vacío = serie de toda la empresa.
        Schema::create('fiscal_series', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->string('document_type', 2);
            $table->string('series', 4);
            $table->unsignedInteger('last_number')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->unique(['company_id', 'document_type', 'series']);
        });

        Schema::create('fiscal_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->foreignId('sale_id')->nullable()->constrained('sales')->nullOnDelete();
            $table->string('document_type', 2);
            $table->string('series', 4);
            $table->unsignedInteger('number');
            $table->timestamp('issued_at');
            $table->string('currency', 3);
            $table->bigInteger('total_amount');
            $table->string('customer_doc_type', 1);
            $table->string('customer_doc_number', 15);
            $table->string('customer_name');
            $table->string('status', 20)->default('pending');
            $table->string('response_code', 10)->nullable();
            $table->text('response_description')->nullable();
            $table->json('notes')->nullable();
            $table->string('hash', 100)->nullable();
            $table->longText('xml')->nullable();
            $table->longText('cdr')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();

            $table->unique(['company_id', 'document_type', 'series', 'number']);
            $table->index(['company_id', 'sale_id']);
        });

        // Comprador tal como se pidió en la caja (no hay maestro de clientes todavía).
        Schema::table('sales', function (Blueprint $table) {
            $table->string('receipt_type', 10)->nullable()->after('payment_condition');
            $table->string('customer_doc_type', 1)->nullable()->after('receipt_type');
            $table->string('customer_doc_number', 15)->nullable()->after('customer_doc_type');
            $table->string('customer_name')->nullable()->after('customer_doc_number');
            $table->string('customer_address')->nullable()->after('customer_name');
        });

        // Una venta sin comprobante no está «pendiente»: el estado queda vacío.
        Schema::table('sales', function (Blueprint $table) {
            $table->string('fiscal_status')->nullable()->default(null)->change();
        });

        // Lo emitido antes usaba un emisor de demostración en beta: no tiene valor tributario.
        DB::table('sales')->update(['fiscal_status' => null, 'fiscal_errors' => null]);
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropColumn(['receipt_type', 'customer_doc_type', 'customer_doc_number', 'customer_name', 'customer_address']);
        });

        Schema::dropIfExists('fiscal_documents');
        Schema::dropIfExists('fiscal_series');
        Schema::dropIfExists('fiscal_settings');
    }
};
