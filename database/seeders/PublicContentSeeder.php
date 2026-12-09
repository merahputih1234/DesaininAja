<?php

namespace Database\Seeders;

use App\Models\PortfolioItem;
use App\Models\Testimonial;
use Illuminate\Database\Seeder;

/** Konten awal dari laporan akhir. Idempoten, dan tidak menimpa perubahan admin. */
class PublicContentSeeder extends Seeder
{
    public function run(): void
    {
        // Tanggapan asli Bos Rizky (Laporan Akhir, Gambar 9). Rating tidak ditampilkan karena ia tidak memberi angka.
        Testimonial::firstOrCreate(
            ['client_name' => 'Bos Rizky, Kedai Muda-Mudi'],
            ['content' => 'Wuih!', 'is_published' => true]
        );

        // Default kolom is_published = 1, jadi wajib diset false: gambar belum ada dan izin klien perlu dipastikan.
        $items = [
            ['Banner Bengkel Motor Sensi Project', 'Banner', 'Banner bengkel ukuran 4×3 m.'],
            ['Banner Yoko Paint & Body Repair', 'Banner', 'Banner bengkel cat ukuran 6×2 m.'],
            ['Banner Toko Imam', 'Banner', 'Banner toko sembako dan keperluan sehari-hari.'],
            ['Poster undangan Muslimat NU Ranting Teluk', 'Poster', 'Poster undangan pengajian dan khataman.'],
            ['Feeds menu Kedai Muda-Mudi', 'Feeds Instagram', 'Feeds menu coffee, non coffee, makanan, dan promo bundling.'],
        ];
        foreach ($items as $i => [$title, $category, $description]) {
            PortfolioItem::firstOrCreate(
                ['title' => $title],
                ['category' => $category, 'description' => $description, 'is_published' => false, 'sort_order' => $i + 1]
            );
        }
    }
}
