<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['customer_advances', 'supplier_advances'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->foreignId('opening_journal_line_id')->nullable()
                    ->constrained('journal_entry_lines')->restrictOnDelete();
            });
        }
    }

    public function down(): void
    {
        foreach (['customer_advances', 'supplier_advances'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropConstrainedForeignId('opening_journal_line_id'));
        }
    }
};
