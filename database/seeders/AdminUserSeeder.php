<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('djam.admin.email');
        $name = config('djam.admin.name');
        $password = config('djam.admin.password');

        $existing = User::where('email', $email)->first();

        if ($existing) {
            $this->command?->info("Admin user already exists: {$email}. Skipping.");
            return;
        }

        if (! $password) {
            $this->command?->warn('ADMIN_PASSWORD is not set. Skipping admin user creation.');
            $this->command?->warn('Set ADMIN_NAME, ADMIN_EMAIL, and ADMIN_PASSWORD before running this seeder.');
            return;
        }

        User::create([
            'name' => $name,
            'email' => $email,
            'password' => Hash::make($password),
        ]);

        $this->command?->info("Admin user created: {$email}");
    }
}
