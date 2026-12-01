<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    /**
     * Creates the first studio admin so someone can log in. Run once on a new install:
     *   php artisan db:seed --force
     * It prints a one-time password; change it under Users after signing in.
     */
    public function run(): void
    {
        if (User::where('role', UserRole::Admin)->exists()) {
            $this->command?->info('An admin already exists; nothing to do.');

            return;
        }

        $email = env('ADMIN_EMAIL', 'admin@example.com');
        $password = Str::password(16, symbols: false);
        User::create(['first_name' => 'Studio', 'last_name' => 'Admin', 'email' => $email, 'password' => $password, 'role' => UserRole::Admin]);

        $this->command?->warn("Admin created: {$email} / {$password}");
    }
}
