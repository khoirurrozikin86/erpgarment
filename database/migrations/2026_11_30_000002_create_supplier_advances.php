<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('supplier_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('chart_of_account_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_id');
            $table->date('paid_date');
            $table->decimal('amount', 18, 2);
            $table->string('reference_number', 150)->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'request_id']);
            $table->index(['company_id', 'supplier_id']);
        });
        Schema::create('supplier_advance_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('supplier_advance_id')->constrained()->restrictOnDelete();
            $table->foreignId('goods_receipt_id')->constrained()->restrictOnDelete();
            $table->foreignId('journal_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->uuid('request_id');
            $table->date('allocated_date');
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['goods_receipt_id', 'request_id'], 'supplier_advance_allocation_request_unique');
            $table->index(['goods_receipt_id', 'allocated_date'], 'supplier_advance_allocation_receipt_date_index');
        });
        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->foreignId('supplier_advance_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cash_bank_transactions', fn (Blueprint $table) => $table->dropConstrainedForeignId('supplier_advance_id'));
        Schema::dropIfExists('supplier_advance_allocations');
        Schema::dropIfExists('supplier_advances');
    }
};
