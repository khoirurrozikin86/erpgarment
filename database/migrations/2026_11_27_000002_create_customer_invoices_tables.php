<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_id')->constrained()->restrictOnDelete();
            $table->foreignId('goods_sent_note_id')->nullable()->constrained()->restrictOnDelete();
            $table->foreignId('journal_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_id');
            $table->string('number', 100);
            $table->date('invoice_date');
            $table->date('due_date');
            $table->decimal('total', 18, 2);
            $table->timestamps();
            $table->unique(['company_id', 'number']);
            $table->unique(['company_id', 'request_id']);
            $table->index(['company_id', 'customer_id', 'invoice_date'], 'customer_invoices_report_index');
        });

        Schema::create('customer_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_invoice_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 18, 2);
            $table->decimal('total', 18, 2);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_invoice_lines');
        Schema::dropIfExists('customer_invoices');
    }
};
