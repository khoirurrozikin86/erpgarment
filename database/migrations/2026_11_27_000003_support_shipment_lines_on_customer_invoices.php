<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('customer_invoice_lines', function (Blueprint $table) {
            $table->decimal('quantity', 18, 4)->change();
            $table->decimal('unit_price', 18, 4)->change();
            $table->foreignId('goods_sent_note_item_id')->nullable()->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        throw new RuntimeException('Returning to integer quantities and two-decimal prices can lose invoice data.');
    }
};
