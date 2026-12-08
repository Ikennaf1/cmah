<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class FhirPermissionSeeder extends Seeder
{
    public function run(): void
    {
        $guard = 'web';

        $manageAssignments = Permission::findOrCreate(
            'manage patient assignments',
            $guard
        );

        $admin = Role::findOrCreate('admin', $guard);

        $admin->givePermissionTo($manageAssignments);

        // Ensure the Super Admin role exists.
        Role::findOrCreate('super-admin', $guard);
    }
}
