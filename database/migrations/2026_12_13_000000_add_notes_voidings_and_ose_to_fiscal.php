<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Comunicación de baja (facturas, RA) o resumen diario de anulación (boletas, RC).
        // Una por comprobante: así funciona igual con SUNAT directo y con un OSE.
        Schema::create('fiscal_voidings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained('companies')->cascadeOnDelete();
            $table->string('type', 2);
            $table->date('issued_on');
            $table->unsignedInteger('sequence');
            $table->string('reason');
            $table->string('status', 20)->default('pending');
            $table->string('ticket', 60)->nullable();
            $table->string('response_code', 10)->nullable();
            $table->text('response_description')->nullable();
            $table->longText('xml')->nullable();
            $table->longText('cdr')->nullable();
            $table->unsignedSmallInteger('attempts')->default(0);
            $table->timestamps();

            $table->unique(['company_id', 'type', 'issued_on', 'sequence']);
        });

        Schema::table('fiscal_documents', function (Blueprint $table) {
            $table->bigInteger('taxed_amount')->nullable()->after('total_amount');
            $table->bigInteger('tax_amount')->nullable()->after('taxed_amount');
            $table->foreignId('reference_document_id')->nullable()->after('sale_id')->constrained('fiscal_documents')->nullOnDelete();
            $table->foreignId('sale_return_id')->nullable()->after('reference_document_id')->constrained('sale_returns')->nullOnDelete();
            $table->string('note_reason_code', 2)->nullable()->after('customer_name');
            $table->string('note_reason')->nullable()->after('note_reason_code');
            // Líneas de una nota de débito escrita a mano (las demás salen de la venta o la devolución).
            $table->json('manual_lines')->nullable()->after('note_reason');
            $table->foreignId('voiding_id')->nullable()->after('status')->constrained('fiscal_voidings')->nullOnDelete();
            $table->timestamp('voided_at')->nullable()->after('voiding_id');
            // Enlaces que devuelve un OSE (PDF, XML, CDR) cuando no entrega los archivos.
            $table->json('links')->nullable()->after('cdr');
        });

        Schema::table('fiscal_settings', function (Blueprint $table) {
            $table->string('ose_url')->nullable()->after('certificate_expires_at');
            $table->text('ose_token')->nullable()->after('ose_url');
        });
    }

    public function down(): void
    {
        Schema::table('fiscal_settings', function (Blueprint $table) {
            $table->dropColumn(['ose_url', 'ose_token']);
        });

        Schema::table('fiscal_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('reference_document_id');
            $table->dropConstrainedForeignId('sale_return_id');
            $table->dropConstrainedForeignId('voiding_id');
            $table->dropColumn(['taxed_amount', 'tax_amount', 'note_reason_code', 'note_reason', 'manual_lines', 'voided_at', 'links']);
        });

        Schema::dropIfExists('fiscal_voidings');
    }
};
