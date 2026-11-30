<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->boolean('is_cash_sale')->default(false);
            $table->index(['company_id', 'is_cash_sale', 'invoice_date'], 'cash_sales_date_index');
        });
        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            $table->foreignId('product_id')->nullable()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoice_lines', fn (Blueprint $table) => $table->dropConstrainedForeignId('product_id'));
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->dropIndex('cash_sales_date_index');
            $table->dropColumn('is_cash_sale');
        });
    }
};
