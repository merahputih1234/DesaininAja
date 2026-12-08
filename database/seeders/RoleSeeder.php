<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach ([
            ['admin', 'Admin / Owner'],
            ['bendahara', 'Bendahara'],
            ['karyawan', 'Karyawan'],
        ] as [$name, $label]) {
            DB::table('roles')->updateOrInsert(
                ['name' => $name],
                ['label' => $label, 'created_at' => now(), 'updated_at' => now()]
            );
        }
    }
}
