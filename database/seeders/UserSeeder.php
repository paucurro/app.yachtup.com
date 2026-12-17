<?php

namespace Database\Seeders;

use App\Enums\Language;
use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Demo staff. All passwords are "password".
     */
    public function run(): void
    {
        $users = [
            ['Administración YachtUp', 'admin@yachtup.test', Role::Admin, '#475569', Language::Spanish, true],
            ['Margalida Coll', 'oficina@yachtup.test', Role::Office, '#0891b2', Language::Spanish, true],
            ['Laura Serra', 'laura.serra@yachtup.test', Role::Office, '#db2777', Language::Spanish, true],
            ['Toni Ferrer', 'tecnico@yachtup.test', Role::Technician, '#2563eb', Language::Spanish, true],
            ['Biel Mas', 'biel.mas@yachtup.test', Role::Technician, '#16a34a', Language::Spanish, true],
            ['Lukas Becker', 'lukas.becker@yachtup.test', Role::Technician, '#ea580c', Language::German, true],
            ['James Walker', 'james.walker@yachtup.test', Role::Technician, '#9333ea', Language::English, true],
            ['Miquel Oliver', 'miquel.oliver@yachtup.test', Role::Technician, '#a16207', Language::Spanish, false],
        ];

        foreach ($users as [$name, $email, $role, $color, $locale, $active]) {
            User::query()->updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => 'password',
                'role' => $role,
                'color' => $color,
                'locale' => $locale,
                'active' => $active,
                'email_verified_at' => now(),
            ]);
        }
    }
}
