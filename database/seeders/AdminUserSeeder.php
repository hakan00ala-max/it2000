<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\StaffUser;
use Illuminate\Database\Seeder;

/** Creates the first admin from .env (ADMIN_MOBILE / ADMIN_NAME / ADMIN_PASSWORD). The password is never stored in code. */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $mobile = \App\Support\Mobile::normalize((string) env('ADMIN_MOBILE'));
        $password = env('ADMIN_PASSWORD');

        if (! $mobile || ! $password) {
            $this->command?->warn('ADMIN_MOBILE / ADMIN_PASSWORD are not set in .env; skipping admin creation.');

            return;
        }
        if (strlen($password) < 12) {
            throw new \RuntimeException('ADMIN_PASSWORD must be at least 12 characters.');
        }

        StaffUser::updateOrCreate(
            ['mobile' => $mobile],
            [
                'name' => env('ADMIN_NAME', 'مدیر سایت'),
                'password' => $password,            // hashed by the model cast
                'role_id' => Role::where('code', 'admin')->value('id'),
                'status' => 'active',
                'must_change_password' => true,     // forced change at first login
            ]
        );
    }
}
