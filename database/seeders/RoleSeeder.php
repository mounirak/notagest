<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (['notaire', 'secretaire', 'client'] as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $accounts = [
            ['Me Karim Benali', 'notaire@notagest.test', 'notaire'],
            ['Salma Idrissi', 'secretaire@notagest.test', 'secretaire'],
            ['Youssef Alaoui', 'client@notagest.test', 'client'],
        ];

        foreach ($accounts as [$name, $email, $role]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => bcrypt('password')]
            );
            $user->syncRoles([$role]);
        }
    }
}
