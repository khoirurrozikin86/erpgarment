<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cash_bank_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('from_account_id')->constrained('cash_bank_accounts')->restrictOnDelete();
            $table->foreignId('to_account_id')->constrained('cash_bank_accounts')->restrictOnDelete();
            $table->foreignId('journal_entry_id')->unique()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->uuid('request_id');
            $table->date('transfer_date');
            $table->decimal('amount', 18, 2);
            $table->string('reference_number', 150)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'request_id']);
            $table->index(['company_id', 'transfer_date']);
        });

        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->foreignId('cash_bank_transfer_id')->nullable()->constrained()->restrictOnDelete();
            $table->unique(['cash_bank_transfer_id', 'direction'], 'cash_bank_transfer_direction_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cash_bank_transactions', function (Blueprint $table) {
            $table->dropUnique('cash_bank_transfer_direction_unique');
            $table->dropConstrainedForeignId('cash_bank_transfer_id');
        });
        Schema::dropIfExists('cash_bank_transfers');
    }
};
