<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_invoice_receipts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('cash_bank_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('received_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_id');
            $table->date('payment_date');
            $table->decimal('amount', 18, 2);
            $table->string('reference_number', 150)->nullable();
            $table->timestamps();
            $table->unique(['customer_invoice_id', 'request_id'], 'invoice_receipts_request_unique');
            $table->index(['customer_invoice_id', 'payment_date'], 'invoice_receipts_date_index');
        });

        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->foreignId('customer_invoice_receipt_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->dropConstrainedForeignId('customer_invoice_receipt_id');
        });
        Schema::dropIfExists('customer_invoice_receipts');
    }
};
