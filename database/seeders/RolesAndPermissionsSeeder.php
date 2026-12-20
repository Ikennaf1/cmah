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
        $role = Role::findOrCreate('super-admin');
        $role = Role::findOrCreate('admin');
        $role = Role::findOrCreate('doctor');
        $role = Role::findOrCreate('nurse');
        $role = Role::findOrCreate('specialist');
        $role = Role::findOrCreate('pharmacist');
        $role = Role::findOrCreate('lab-technician');
        $role = Role::findOrCreate('radiologist');
        $role = Role::findOrCreate('accountant');
        $role = Role::findOrCreate('store-keeper');
        $role = Role::findOrCreate('receptionist');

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
