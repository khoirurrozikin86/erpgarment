<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->mediumText('signature_image')->nullable());
        Schema::table('purchase_requests', function (Blueprint $table) {
            $table->string('reviewer_name')->nullable();
            $table->mediumText('approval_signature')->nullable();
        });
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->string('approval_status', 16)->default('draft');
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('approver_name')->nullable();
            $table->mediumText('approval_signature')->nullable();
            $table->text('approval_note')->nullable();
        });

        $roles = [
            'manager_indonesia' => ['dashboard.view', 'purchase-requests.view', 'purchase-requests.approve'],
            'manager_china' => ['dashboard.view', 'purchase-orders.view', 'purchase-orders.approve'],
        ];

        foreach ($roles as $name => $permissions) {
            $role = Role::findOrCreate($name, 'web');
            foreach ($permissions as $permission) {
                $role->givePermissionTo(Permission::findOrCreate($permission, 'web'));
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    public function down(): void
    {
        Schema::table('purchase_orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('approved_by');
            $table->dropColumn(['approval_status', 'approved_at', 'approver_name', 'approval_signature', 'approval_note']);
        });
        Schema::table('purchase_requests', fn (Blueprint $table) => $table->dropColumn(['reviewer_name', 'approval_signature']));
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('signature_image'));
    }
};
