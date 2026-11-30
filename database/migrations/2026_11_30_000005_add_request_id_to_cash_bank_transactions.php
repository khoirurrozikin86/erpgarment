<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->uuid('request_id')->nullable();
            $table->unique(['company_id', 'request_id'], 'cash_bank_transaction_request_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->dropUnique('cash_bank_transaction_request_unique');
            $table->dropColumn('request_id');
        });
    }
};
