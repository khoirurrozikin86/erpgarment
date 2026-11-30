<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('company_id')->constrained()->restrictOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('code', 30);
            $table->string('name', 100);
            $table->date('effective_date');
            $table->decimal('percentage', 7, 4);
            $table->string('reference', 150)->nullable();
            $table->timestamps();
            $table->unique(['company_id', 'code', 'effective_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
    }
};
