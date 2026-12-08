<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class ReferenceSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // Layanan & harga awal (bisa diubah admin)
        $services = [
            ['Poster / Feeds Promosi UMKM',    'poster-feeds-umkm', 35000, 50000, false, 1],
            ['CV ATS-Friendly / Kreatif',      'cv',                25000, 40000, false, 2],
            ['Paket Desain Event',             'paket-event',       60000, 100000, false, 3],
            ['Banner / Baliho / Atribut',      'banner-baliho',     50000, 120000, false, 4],
            ['Express (tambahan)',             'express',           10000, 10000, true,  5],
        ];
        foreach ($services as [$name, $slug, $min, $max, $addon, $sort]) {
            DB::table('services')->updateOrInsert(['slug' => $slug], [
                'name' => $name, 'price_min' => $min, 'price_max' => $max,
                'is_addon' => $addon, 'is_active' => true, 'sort_order' => $sort,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        foreach (['Iklan', 'Promosi', 'Operasional', 'Transportasi', 'Kuota internet',
                  'Peralatan', 'Administrasi', 'Lain-lain'] as $name) {
            DB::table('expense_categories')->updateOrInsert(
                ['name' => $name], ['created_at' => $now, 'updated_at' => $now]
            );
        }

        // code, nama, arah bawaan, is_revenue, is_expense
        $cats = [
            ['capital_in',       'Modal awal / tambahan modal',  'in',  false, false],
            ['income_dp',        'Pendapatan: DP',               'in',  true,  false],
            ['income_payment',   'Pendapatan: Pelunasan/Tunai',  'in',  true,  false],
            ['expense',          'Pengeluaran / beban',          'out', false, true],
            ['refund',           'Pengembalian dana',            'out', true,  false],
            ['owner_withdrawal', 'Penarikan pemilik',            'out', false, false],
        ];
        foreach ($cats as [$code, $name, $dir, $rev, $exp]) {
            DB::table('transaction_categories')->updateOrInsert(['code' => $code], [
                'name' => $name, 'default_direction' => $dir,
                'is_revenue' => $rev, 'is_expense' => $exp,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $settings = [
            'business_name'       => 'DesaininAja',
            'opening_balance'     => '100000',
            'max_major_revisions' => '3',
            'dp_percent'          => '50',
            'whatsapp_number'     => '',
        ];
        foreach ($settings as $k => $v) {
            DB::table('business_settings')->updateOrInsert(['key' => $k], [
                'value' => $v, 'created_at' => $now, 'updated_at' => $now,
            ]);
        }
    }
}
