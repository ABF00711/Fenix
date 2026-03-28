<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Check if admin exists to avoid duplication error
        if (!User::where('username', 'admin')->exists()) {
            User::create([
                'username' => 'admin',
                'name' => 'Super Admin',
                'email' => 'admin@fxpanel.net',
                'password' => Hash::make('admin123'),
                'role' => 'admin',
                'status' => 1,
                // 'credit' column does not exist in user table, it is a computed attribute
            ]);
            $this->command->info('✅ Admin user created: admin / admin123');
        } else {
            // Optional: Reset password if exists
            $admin = User::where('username', 'admin')->first();
            $admin->update(['password' => Hash::make('admin123')]);
            $this->command->info('↻ Admin password reset to: admin123');
        }
    }
}
