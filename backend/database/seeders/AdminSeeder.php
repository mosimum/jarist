<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $phone = env('ADMIN_PHONE', '09120000000');
        $email = env('ADMIN_EMAIL', 'admin@jarist.ir');
        $password = env('ADMIN_PASSWORD');

        if (! $password) {
            $password = Str::password(16);
            $this->command?->warn("ADMIN_PASSWORD was not set; generated admin password: {$password} (shown once — save it in the password manager).");
        }

        $admin = User::firstOrCreate(
            ['phone' => $phone],
            [
                'name' => 'مدیر جاریست',
                'email' => $email,
                'password' => $password,
                'is_admin' => true,
                'status' => 'active',
            ],
        );

        $admin->update([
            'is_admin' => true,
            'email' => $admin->email ?: $email,
        ]);

        if (! $admin->password) {
            $admin->update(['password' => $password]);
        }

        $admin->assignRole('super_admin');
    }
}
