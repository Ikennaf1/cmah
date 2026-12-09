<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        // Create super admin role
        $role = Role::findOrCreate(['name' => 'super-admin']);
        $role = Role::findOrCreate(['name' => 'admin']);

        // Create permissions
        // Permission::create(['name' => 'edit articles']);
        // Permission::create(['name' => 'delete articles']);

        // Create roles and assign permissions
        // $role = Role::create(['name' => 'writer']);
        // $role->givePermissionTo('edit articles');

        // $admin = Role::create(['name' => 'super-admin']);
        // $admin->givePermissionTo(Permission::all());
    }
}
