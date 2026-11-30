<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_request_id')->nullable()->change();
            $table->foreignId('company_id')->nullable()->constrained()->restrictOnDelete();
            $table->uuid('request_id')->nullable();
            $table->unique(['company_id', 'request_id'], 'purchase_orders_company_request_unique');
        });

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_request_item_id')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (\Illuminate\Support\Facades\DB::table('purchase_orders')->whereNull('purchase_request_id')->exists()) {
            throw new RuntimeException('General purchase orders exist. Restore a database backup before rolling back.');
        }

        Schema::table('purchase_order_items', function (Blueprint $table) {
            $table->unsignedBigInteger('purchase_request_item_id')->nullable(false)->change();
        });

        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropUnique('purchase_orders_company_request_unique');
            $table->dropConstrainedForeignId('company_id');
            $table->dropColumn('request_id');
            $table->unsignedBigInteger('purchase_request_id')->nullable(false)->change();
        });
    }
};
