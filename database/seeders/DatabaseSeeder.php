<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call(RolesAndPermissionsSeeder::class);

        // Create Super-admin user
        User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'super-admin@cmah.com',
            'email_verified_at' => date('Y-m-d H:i:s'),
            'approval_status' => 'approved',
            'approved_at' => date('Y-m-d H:i:s'),
            'approved_by' => '1',
            'password' => Hash::make('password123'),
        ]);

        // Assign super-admin role to user 1
        $user = User::find(1);
        $user->assignRole('super-admin');
    }
}
