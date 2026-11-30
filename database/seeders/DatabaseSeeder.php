<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(RolesPermissionsSeeder::class);

        $email = env('REPES_ADMIN_EMAIL');
        $password = env('REPES_ADMIN_PASSWORD');

        if ($email && $password) {
            User::updateOrCreate(
                ['email' => mb_strtolower($email)],
                [
                    'name' => env('REPES_ADMIN_NAME', 'Administrateur REPES'),
                    'password' => Hash::make($password),
                    'role_id' => Role::where('code', 'super_admin')->value('id'),
                    'active' => true,
                    'email_verified_at' => now(),
                ]
            );
        }
    }
}
