<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Spatie\Permission\Models\Role;

class PurchasingManagerUsersSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['manager_indo@gmail.com', 'Manager Indonesia', 'manager_indonesia'],
            ['manager_china@gmail.com', 'Manager China', 'manager_china'],
        ];

        $results = DB::transaction(function () use ($accounts) {
            $results = [];
            foreach ($accounts as [$email, $name, $roleName]) {
                $role = Role::findByName($roleName, 'web');
                $user = User::query()->where('email', $email)->first();
                $password = null;
                if (! $user) {
                    $password = Str::password(24, symbols: false);
                    $user = User::create(['email' => $email, 'name' => $name, 'password' => $password]);
                }

                $user->assignRole($role);
                $results[] = [$email, $roleName, $password];
            }

            return $results;
        });

        foreach ($results as [$email, $role, $password]) {
            $this->command?->line($password === null
                ? "{$email} ({$role}) — kata sandi akun yang sudah ada tetap berlaku."
                : "{$email} ({$role}) — kata sandi awal: {$password}");
        }
    }
}
