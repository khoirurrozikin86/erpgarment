<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('subcontract_material_issue_items', function (Blueprint $table) {
            $table->foreignId('production_order_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('source_stage', 16)->nullable();
            $table->foreignId('source_issue_item_id')->nullable();
            $table->foreign('source_issue_item_id', 'subcontract_wip_source_fk')
                ->references('id')->on('subcontract_material_issue_items')->restrictOnDelete();
            $table->index(['production_order_id', 'source_stage'], 'subcontract_wip_mo_stage_idx');
        });
    }

    public function down(): void
    {
        Schema::table('subcontract_material_issue_items', function (Blueprint $table) {
            $table->dropForeign('subcontract_wip_source_fk');
            $table->dropIndex('subcontract_wip_mo_stage_idx');
            $table->dropConstrainedForeignId('production_order_id');
            $table->dropColumn(['source_stage', 'source_issue_item_id']);
        });
    }
};
