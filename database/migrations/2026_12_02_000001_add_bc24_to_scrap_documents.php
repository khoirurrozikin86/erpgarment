<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['scrap_receipt_documents', 'scrap_issue_documents'] as $table) {
            Schema::table($table, function (Blueprint $table) {
                $table->string('bc24_number', 100)->nullable();
                $table->date('bc24_date')->nullable();
                $table->decimal('bc24_value', 24, 4)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['scrap_receipt_documents', 'scrap_issue_documents'] as $table) {
            Schema::table($table, fn (Blueprint $table) => $table->dropColumn(['bc24_number', 'bc24_date', 'bc24_value']));
        }
    }
};
