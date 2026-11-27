<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('opening_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('journal_entry_line_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('number', 100);
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['journal_entry_line_id', 'customer_id', 'number'], 'opening_customer_document_unique');
            $table->unique(['journal_entry_line_id', 'supplier_id', 'number'], 'opening_supplier_document_unique');
        });

        Schema::create('opening_document_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('opening_document_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_bank_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_id');
            $table->date('payment_date');
            $table->decimal('amount', 18, 2);
            $table->string('reference_number', 150)->nullable();
            $table->timestamps();
            $table->unique(['opening_document_id', 'request_id'], 'opening_payment_request_unique');
        });

        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->foreignId('opening_document_payment_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_bank_transactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('opening_document_payment_id'));
        Schema::dropIfExists('opening_document_payments');
        Schema::dropIfExists('opening_documents');
    }
};
