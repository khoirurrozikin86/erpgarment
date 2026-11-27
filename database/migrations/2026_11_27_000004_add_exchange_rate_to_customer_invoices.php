<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoices', function (Blueprint $table) {
            $table->char('source_currency', 3)->nullable();
            $table->decimal('exchange_rate', 18, 6)->nullable();
        });

        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            $table->decimal('source_unit_price', 18, 4)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('customer_invoice_lines', fn (Blueprint $table) => $table->dropColumn('source_unit_price'));
        Schema::table('customer_invoices', fn (Blueprint $table) => $table->dropColumn(['source_currency', 'exchange_rate']));
    }
};
