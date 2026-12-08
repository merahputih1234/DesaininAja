<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Data historis praktik usaha DesaininAja 2026. Aman dijalankan berulang (idempoten).
 *
 * PERHATIAN: status pesanan No.6 dan No.10 mengikuti master prompt ("dibatalkan").
 * Laporan .docx menulis keduanya masih menunggu pelunasan. Jika yang benar versi laporan,
 * ubah dua nilai 'dibatalkan' di bawah menjadi 'menunggu_pelunasan'. Angka kas tidak berubah.
 */
class HistoricalDataSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function () {
            $cat = DB::table('transaction_categories')->pluck('id', 'code');
            $svc = DB::table('services')->pluck('id', 'slug');
            $designer = fn (string $first) => DB::table('employees')
                ->join('users', 'users.id', '=', 'employees.user_id')
                ->where('users.email', strtolower($first) . '@desaininaja.test')
                ->value('employees.id');
            $now = now();

            // no, tanggal, klien, segmen, layanan, uraian, qty, total, express, status, desainer, dibayar, jenis bayar
            $rows = [
                [1,  '2026-10-15', 'Mas Mekanik (Sensi Project)', 'umkm',      'banner-baliho',     'Banner bengkel 4x3',        1, 115000, false, 'selesai',    'Fadila', 115000, 'pelunasan'],
                [2,  '2026-10-15', 'Bengkel Cat Pak Yoko',        'umkm',      'banner-baliho',     'Banner bengkel cat 6x2',    1, 115000, false, 'selesai',    'Fadila', 115000, 'pelunasan'],
                [3,  '2026-11-10', 'Warung Pak Jeng',             'umkm',      'poster-feeds-umkm', 'Poster promo menu',         1, 40000,  false, 'selesai',    'Fadila', 40000,  'pelunasan'],
                [4,  '2026-11-13', 'Rizky A.',                    'mahasiswa', 'cv',                'CV',                        1, 30000,  false, 'selesai',    'Della',  30000,  'pelunasan'],
                [5,  '2026-11-15', 'Kedai Muda-Mudi',             'umkm',      'poster-feeds-umkm', 'Poster promo menu (express)', 1, 50000, true,  'selesai',    'Fadila', 50000,  'pelunasan'],
                [6,  '2026-11-18', 'Salsa M.',                    'mahasiswa', 'cv',                'CV kreatif (express)',      1, 45000,  true,  'dibatalkan', 'Della',  22500,  'dp'],
                [7,  '2026-11-20', 'Muslimat NU Teluk',           'event',     'poster-feeds-umkm', 'Poster promo x2',           2, 45000,  false, 'selesai',    'Della',  90000,  'pelunasan'],
                [8,  '2026-11-23', 'ZOI Thrifting',               'umkm',      'poster-feeds-umkm', 'Poster promo (express)',    1, 45000,  true,  'selesai',    'Fadila', 45000,  'pelunasan'],
                [9,  '2026-11-25', 'Toko Imam',                   'umkm',      'banner-baliho',     'Banner toko',               1, 100000, false, 'selesai',    'Della',  100000, 'pelunasan'],
                [10, '2026-11-28', 'Es Teh Jumbo',                'umkm',      'poster-feeds-umkm', 'Poster promo',              1, 50000,  false, 'dibatalkan', null,     0,      null],
            ];

            foreach ($rows as [$no, $date, $client, $segment, $slug, $desc, $qty, $total, $express, $status, $des, $paid, $payType]) {
                DB::table('customers')->updateOrInsert(['name' => $client], [
                    'segment' => $segment, 'created_at' => $now, 'updated_at' => $now,
                ]);
                $customerId = DB::table('customers')->where('name', $client)->value('id');

                $orderNo = sprintf('DA-H-%02d', $no);
                $cancelled = $status === 'dibatalkan';
                DB::table('orders')->updateOrInsert(['order_no' => $orderNo], [
                    'customer_id' => $customerId,
                    'designer_id' => $des ? $designer($des) : null,
                    'status' => $status, 'ordered_at' => $date,
                    'total_price' => $total, 'is_express' => $express,
                    'source' => 'manual', 'is_historical' => true,
                    'cancelled_at' => $cancelled ? $date : null,
                    'cancel_reason' => $cancelled
                        ? ($paid > 0 ? 'DP hangus (data historis)' : 'Belum membayar (data historis)') : null,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
                $orderId = DB::table('orders')->where('order_no', $orderNo)->value('id');

                DB::table('order_items')->updateOrInsert(
                    ['order_id' => $orderId, 'service_id' => $svc[$slug]],
                    ['description' => $desc, 'qty' => $qty, 'unit_price' => $total / $qty,
                     'is_express' => $express, 'subtotal' => $total,
                     'created_at' => $now, 'updated_at' => $now]
                );

                if ($paid > 0) {
                    DB::table('payments')->updateOrInsert(
                        ['order_id' => $orderId, 'type' => $payType],
                        ['amount' => $paid, 'received_at' => $date, 'status' => 'verified',
                         'created_at' => $now, 'updated_at' => $now]
                    );
                    $paymentId = DB::table('payments')
                        ->where(['order_id' => $orderId, 'type' => $payType])->value('id');

                    DB::table('financial_transactions')->updateOrInsert(
                        ['txn_no' => sprintf('TRX-H-%02d', $no)],
                        ['transaction_date' => $date, 'date_verified' => true,
                         'category_id' => $cat[$payType === 'dp' ? 'income_dp' : 'income_payment'],
                         'direction' => 'in', 'amount' => $paid, 'counterparty' => $client,
                         'description' => "Penerimaan {$orderNo}: {$desc}",
                         'order_id' => $orderId, 'payment_id' => $paymentId,
                         'status' => 'approved', 'source' => 'manual', 'is_historical' => true,
                         'created_at' => $now, 'updated_at' => $now]
                    );
                }
            }

            // Modal awal & beban: tanggal tidak tersedia di laporan -> TIDAK dikarang.
            $others = [
                ['TRX-H-00', $cat['capital_in'], 'in',  100000, 'Modal awal kas kelompok', null],
                ['TRX-H-11', $cat['expense'],    'out', 90000,  'Biaya iklan media sosial (3 minggu x Rp30.000); tanggal rinci tidak tersedia',
                    DB::table('expense_categories')->where('name', 'Iklan')->value('id')],
                ['TRX-H-12', $cat['expense'],    'out', 45000,  'Biaya operasional: cetak sampel dan kuota tambahan; tanggal rinci tidak tersedia',
                    DB::table('expense_categories')->where('name', 'Operasional')->value('id')],
            ];
            foreach ($others as [$txn, $catId, $dir, $amount, $desc, $expCat]) {
                DB::table('financial_transactions')->updateOrInsert(['txn_no' => $txn], [
                    'transaction_date' => null, 'date_verified' => false,
                    'category_id' => $catId, 'direction' => $dir, 'amount' => $amount,
                    'description' => $desc, 'expense_category_id' => $expCat,
                    'status' => 'approved', 'source' => 'manual', 'is_historical' => true,
                    'created_at' => $now, 'updated_at' => $now,
                ]);
            }
        });

        $this->verifyTotals();
    }

    /** Pengecekan otomatis terhadap angka ringkasan historis. */
    private function verifyTotals(): void
    {
        $net = fn (string $flag, string $plus) => (int) DB::table('financial_transactions as f')
            ->join('transaction_categories as c', 'c.id', '=', 'f.category_id')
            ->where('f.is_historical', true)->where('f.status', 'approved')
            ->when($flag, fn ($q) => $q->where("c.$flag", true))
            ->selectRaw("COALESCE(SUM(CASE WHEN f.direction = ? THEN f.amount ELSE -f.amount END),0) as s", [$plus])
            ->value('s');

        $revenue = $net('is_revenue', 'in');
        $expense = $net('is_expense', 'out');
        $cash    = $net('', 'in');
        $profit  = $revenue - $expense;

        $expected = ['pendapatan' => 607500, 'beban' => 135000, 'laba' => 472500, 'saldo' => 572500];
        $actual   = ['pendapatan' => $revenue, 'beban' => $expense, 'laba' => $profit, 'saldo' => $cash];

        if ($actual !== $expected) {
            throw new \RuntimeException('Data historis tidak cocok! ' . json_encode(['harusnya' => $expected, 'hasil' => $actual]));
        }
        if ($this->command) {
            $this->command->info('Data historis OK: pendapatan 607.500 | beban 135.000 | laba 472.500 | saldo 572.500');
        }
    }
}
