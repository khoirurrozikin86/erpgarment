<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wip_issue_lines', function (Blueprint $table) {
            $table->foreignId('production_order_id')->nullable()->index()
                ->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('wip_issue_lines', function (Blueprint $table) {
            $table->dropConstrainedForeignId('production_order_id');
        });
    }
};
