<?php

namespace Database\Seeders;

use App\Http\Middleware\RestrictCustomsReportAccess;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CustomsReportPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $permission = Permission::firstOrCreate(
                ['name' => RestrictCustomsReportAccess::PERMISSION, 'guard_name' => 'web'],
                ['group_name' => 'bc-reports'],
            );

            $role = Role::firstOrCreate(['name' => RestrictCustomsReportAccess::ROLE, 'guard_name' => 'web']);
            $role->syncPermissions([$permission]);

            $superAdmin = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
            $superAdmin->givePermissionTo($permission);
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
