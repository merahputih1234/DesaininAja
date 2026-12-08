<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        // Email contoh untuk pengembangan lokal. Ganti dengan email asli nanti.
        $people = [
            ['admin',     'Fakhriza Alwi',     'fakhriza@desaininaja.test', 'Owner'],
            ['bendahara', 'Ifan Nur F.',       'ifan@desaininaja.test',     'Bendahara'],
            ['karyawan',  'Fadila Syifa A.',   'fadila@desaininaja.test',   'Desainer grafis'],
            ['karyawan',  'Della Agnesica P.', 'della@desaininaja.test',    'Desainer grafis'],
            ['karyawan',  'Ronggo Nur M.',     'ronggo@desaininaja.test',   'Marketing, promosi, konten, dan quality control'],
        ];

        $fixed = env('SEED_DEFAULT_PASSWORD');
        $created = [];

        foreach ($people as [$role, $name, $email, $position]) {
            $roleId = DB::table('roles')->where('name', $role)->value('id');
            $user = DB::table('users')->where('email', $email)->first();

            if (! $user) {
                $plain = $fixed ?: Str::random(12);
                $userId = DB::table('users')->insertGetId([
                    'role_id' => $roleId, 'name' => $name, 'email' => $email,
                    'password' => Hash::make($plain), 'is_active' => true,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $created[] = [$email, $plain];
            } else {
                $userId = $user->id; // password TIDAK diubah saat seeder diulang
            }

            DB::table('employees')->updateOrInsert(
                ['user_id' => $userId],
                ['position' => $position, 'created_at' => now(), 'updated_at' => now()]
            );
        }

        if ($created && $this->command) {
            $this->command->warn('Akun baru dibuat. Catat kata sandi ini (hanya tampil sekali):');
            $this->command->table(['Email', 'Kata sandi'], $created);
        }
    }
}
