<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AccountingPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        $modules = [
            'chart-of-accounts' => ['view', 'create', 'update'],
            'journal' => ['view', 'create', 'post', 'delete'],
            'account-payable' => ['view', 'pay'],
            'customer-invoice' => ['view', 'issue', 'receive'],
            'customer-receivable-account' => ['view', 'save'],
            'customer-advance' => ['view', 'receive', 'allocate'],
            'supplier-advance' => ['view', 'pay', 'allocate'],
            'supplier-payable-account' => ['view', 'save'],
            'cash-bank' => ['view', 'create', 'update', 'delete', 'transfer'],
            'cash-bank-report' => ['view'],
            'profit-loss' => ['view'],
            'accounting-period' => ['close', 'reopen'],
            'opening-balance' => ['post'],
            'exchange-rate' => ['view', 'save'],
            'tax-rate' => ['view', 'save'],
            'outgoing-tax-invoice' => ['view', 'create'],
            'incoming-tax-invoice' => ['view', 'create'],
            'tax-register-report' => ['view'],
            'production-material-cost' => ['view'],
            'fixed-asset' => ['view', 'create', 'depreciate'],
            'general-purchase-order' => ['view', 'create', 'issue'],
            'direct-purchase' => ['view', 'create'],
        ];

        $permissions = [];
        $hasGroups = Schema::hasColumn((new Permission)->getTable(), 'group_name');
        foreach ($modules as $module => $actions) {
            foreach ($actions as $action) {
                $permission = Permission::firstOrCreate([
                    'name' => "{$module}.{$action}",
                    'guard_name' => 'web',
                ]);
                if ($hasGroups && $permission->group_name === null) {
                    $permission->group_name = $module;
                    $permission->save();
                }
                $permissions[$module][$action] = $permission;
            }
        }

        $super = Role::firstOrCreate(['name' => 'super_admin', 'guard_name' => 'web']);
        $super->givePermissionTo(collect($permissions)->flatten()->all());

        unset($permissions['accounting-period']['reopen']);
        $accounting = Role::firstOrCreate(['name' => 'accounting', 'guard_name' => 'web']);
        $accounting->syncPermissions(collect($permissions)->flatten()->all());

        $registrar->forgetCachedPermissions();
    }
}
