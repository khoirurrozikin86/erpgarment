<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_order_id')->nullable()->change();
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
            $table->unique(['company_id', 'supplier_id', 'invoice_number'], 'direct_receipt_supplier_invoice_unique');
        });
        Schema::table('goods_receipt_items', fn (Blueprint $table) => $table->unsignedBigInteger('purchase_order_item_id')->nullable()->change());
    }

    public function down(): void
    {
        if (DB::table('goods_receipts')->whereNull('purchase_order_id')->exists()) {
            throw new RuntimeException('Receipts without purchase orders exist. Restore a database backup before rolling back.');
        }

        Schema::table('goods_receipt_items', fn (Blueprint $table) => $table->unsignedBigInteger('purchase_order_item_id')->nullable(false)->change());
        Schema::table('goods_receipts', function (Blueprint $table) {
            $table->dropUnique('direct_receipt_supplier_invoice_unique');
            $table->dropConstrainedForeignId('company_id');
            $table->unsignedBigInteger('purchase_order_id')->nullable(false)->change();
        });
    }
};
