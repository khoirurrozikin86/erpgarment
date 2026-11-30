<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('chart_of_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_id');
            $table->date('received_date');
            $table->decimal('amount', 18, 2);
            $table->string('reference_number', 150)->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'request_id']);
            $table->index(['company_id', 'customer_id']);
        });
        Schema::create('customer_advance_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_advance_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('journal_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->uuid('request_id');
            $table->date('allocated_date');
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['customer_invoice_id', 'request_id'], 'advance_allocation_request_unique');
            $table->index(['customer_invoice_id', 'allocated_date'], 'advance_allocation_invoice_date_index');
        });
        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->foreignId('customer_advance_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_bank_transactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('customer_advance_id'));
        Schema::dropIfExists('customer_advance_allocations');
        Schema::dropIfExists('customer_advances');
    }
};
