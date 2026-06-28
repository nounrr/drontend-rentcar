<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleAndPermissionSeeder extends Seeder
{
    /**
     * Seed roles and permissions.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = [
            'dashboard.view',
            'permissions.view',
            'permissions.manage',
            'roles.view',
            'roles.manage',
            'users.view',
            'users.create',
            'users.edit',
            'users.delete',
            'users.manage-roles',
            'users.manage-permissions',
            'users.deactivate',
            'customers.view',
            'customers.create',
            'customers.edit',
            'orders.view',
            'orders.create',
            'orders.edit',
            'orders.delete',
            'products.view',
            'products.create',
            'products.edit',
            'products.delete',
            'brands.view',
            'brands.manage',
            'categories.view',
            'categories.manage',
            'suppliers.view',
            'suppliers.manage',
            'supplier-orders.view',
            'supplier-orders.manage',
            'payments.view',
            'payments.manage',
            'vehicles.view',
            'vehicles.create',
            'vehicles.edit',
            'vehicles.delete',
            'vehicle-categories.view',
            'vehicle-categories.manage',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        $superAdmin = Role::firstOrCreate([
            'name' => 'super-admin',
            'guard_name' => 'web',
        ]);
        $superAdmin->syncPermissions($permissions);

        $admin = Role::firstOrCreate([
            'name' => 'admin',
            'guard_name' => 'web',
        ]);
        $admin->syncPermissions([
            'dashboard.view',
            'roles.view',
            'roles.manage',
            'permissions.view',
            'users.view',
            'users.create',
            'users.edit',
            'users.manage-roles',
            'users.manage-permissions',
            'customers.view',
            'customers.create',
            'customers.edit',
            'orders.view',
            'orders.create',
            'orders.edit',
            'products.view',
            'products.create',
            'products.edit',
            'brands.view',
            'brands.manage',
            'categories.view',
            'categories.manage',
            'payments.view',
            'payments.manage',
            'vehicles.view',
            'vehicles.create',
            'vehicles.edit',
            'vehicle-categories.view',
            'vehicle-categories.manage',
        ]);

        $staff = Role::firstOrCreate([
            'name' => 'staff',
            'guard_name' => 'web',
        ]);
        $staff->syncPermissions([
            'dashboard.view',
            'users.view',
            'customers.view',
            'orders.view',
            'products.view',
            'vehicles.view',
            'vehicle-categories.view',
        ]);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
