<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('outgoing_tax_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('customer_invoice_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('number', 100);
            $table->date('tax_date');
            $table->decimal('tax_base', 18, 2);
            $table->decimal('tax_amount', 18, 2);
            $table->timestamps();
            $table->unique(['company_id', 'number']);
            $table->index(['company_id', 'tax_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('outgoing_tax_invoices');
    }
};
