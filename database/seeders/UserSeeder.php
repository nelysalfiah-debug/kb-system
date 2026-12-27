<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Akun contoh UNTUK PENGEMBANGAN SAJA. Kata sandi "password" harus diganti
     * sebelum sistem dipakai di praktik yang sebenarnya.
     */
    public function run(): void
    {
        $akun = [
            ['name' => 'Asisten Bidan', 'email' => 'admin@kb.test',  'role' => User::ROLE_ADMIN],
            ['name' => 'Bidan Eni',     'email' => 'bidan@kb.test',  'role' => User::ROLE_BIDAN, 'nip' => null],
            ['name' => 'Pasien Contoh', 'email' => 'pasien@kb.test', 'role' => User::ROLE_PASIEN],
        ];

        foreach ($akun as $row) {
            User::updateOrCreate(
                ['email' => $row['email']],
                $row + ['password' => 'password', 'is_active' => true]
            );
        }
    }
}
