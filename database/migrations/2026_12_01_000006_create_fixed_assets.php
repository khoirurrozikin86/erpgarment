<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fixed_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('asset_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('expense_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('accumulated_account_id')->constrained('chart_of_accounts')->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 50);
            $table->string('name', 150);
            $table->date('acquired_date');
            $table->date('depreciation_start');
            $table->decimal('cost', 18, 2);
            $table->decimal('residual_value', 18, 2);
            $table->unsignedSmallInteger('useful_life_months');
            $table->timestamps();
            $table->unique(['company_id', 'code']);
        });

        Schema::create('fixed_asset_depreciations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fixed_asset_id')->constrained()->restrictOnDelete();
            $table->foreignId('journal_entry_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('period_month');
            $table->decimal('amount', 18, 2);
            $table->timestamps();
            $table->unique(['fixed_asset_id', 'period_month']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fixed_asset_depreciations');
        Schema::dropIfExists('fixed_assets');
    }
};
