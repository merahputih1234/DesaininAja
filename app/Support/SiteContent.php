<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Konten situs di tabel site_contents (key, value), di-cache sampai diubah admin. */
final class SiteContent
{
    /** Key inti yang juga diekspos ke API v1. */
    public const KEYS = ['whatsapp', 'instagram', 'email', 'city', 'about_text'];

    /** Key konten teks & bagian halaman website utama (hanya web admin). */
    public const TEXT_KEYS = [
        'hero_title',
        'hero_subtitle',
        'hero_cta_text',
        'hero_card_1_title',
        'hero_card_2_title',
        'hero_card_3_title',
        'hero_card_3_subtitle',
        'home_services_title',
        'home_services_note',
        'home_steps_title',
        'home_rating_score',
        'home_rating_caption',
        'home_cta_title',
        'home_cta_description',
        'footer_tagline',
        'about_title',
        'services_title',
        'services_subtitle',
        'services_notice_title',
        'services_notice_body',
        'pricing_title',
        'pricing_subtitle',
        'pricing_terms_title',
        'pricing_terms_items',
        'how_title',
        'how_subtitle',
        'portfolio_title',
        'portfolio_subtitle',
        'testimonials_title',
        'testimonials_subtitle',
        'contact_title',
        'contact_subtitle',
        'order_title',
        'order_subtitle',
    ];

    /** Key list terstruktur (disimpan sebagai JSON). */
    public const LIST_KEYS = [
        'home_steps',
        'about_team',
        'how_steps',
    ];

    private const CACHE_KEY = 'site_contents.all';

    /** @return array<string, mixed> */
    public static function defaults(): array
    {
        return [
            'hero_title'             => 'Biar usahamu nggak kelihatan pasaran.',
            'hero_subtitle'          => 'Poster, feeds, CV, banner, dan atribut event. Dikerjakan dari brief kamu',
            'hero_cta_text'          => 'Isi form pemesanan',
            'hero_card_1_title'      => 'Kopi sore diskon',
            'hero_card_2_title'      => 'Nama Kamu',
            'hero_card_3_title'      => 'Panitia',
            'hero_card_3_subtitle'   => 'Pentas Seni',
            'home_services_title'    => 'Mau bikin apa?',
            'home_services_note'     => 'Harga final disepakati sebelum desain dimulai. Express +{express}.',
            'home_steps_title'       => 'Dari chat sampai file jadi',
            'home_rating_score'      => '4,7',
            'home_rating_caption'    => 'Rata-rata kepuasan dari 5, berdasarkan 3 klien yang mengisi penilaian.',
            'home_cta_title'         => 'Deadline mepet? Desainin aja.',
            'home_cta_description'   => 'Jasa desain grafis dari {city}, melayani pesanan online. Dimulai mahasiswa Teknik Informatika Universitas Muhammadiyah Purwokerto, 2026.',
            'footer_tagline'         => 'Jasa desain grafis dari {city} untuk UMKM, mahasiswa, organisasi, dan panitia acara.',
            'about_title'            => 'Lima mahasiswa, satu meja desain',
            'about_text'             => 'Dimulai pada 2026 sebagai praktik usaha mahasiswa Teknik Informatika Universitas Muhammadiyah Purwokerto. Setiap desain dikerjakan dari brief dan dicek keunikannya.',
            'services_title'         => 'Layanan desain',
            'services_subtitle'      => 'Pilih jenis layanan yang sesuai kebutuhan. Buka daftar harga untuk melihat perkiraan biaya.',
            'services_notice_title'  => 'Sebelum pesan',
            'services_notice_body'   => 'DP minimal 50% untuk paket event dan pesanan bernilai besar. Maksimal 3 revisi mayor. File resolusi tinggi dikirim setelah pelunasan.',
            'pricing_title'          => 'Daftar harga',
            'pricing_subtitle'       => 'Harga final tergantung ukuran dan tingkat kerumitan, dan disepakati sebelum desain dimulai.',
            'pricing_terms_title'    => 'Ketentuan pemesanan',
            'pricing_terms_items'    => "DP minimal 50% untuk paket event dan pesanan bernilai besar.\nMaksimal 3 revisi mayor per pesanan.\nFile final beresolusi tinggi dikirim setelah pelunasan.",
            'how_title'              => 'Cara pesan',
            'how_subtitle'           => 'Tujuh langkah dari chat pertama sampai file jadi.',
            'portfolio_title'        => 'Hasil kerja kami',
            'portfolio_subtitle'     => 'Poster, feeds, CV, dan kebutuhan acara.',
            'testimonials_title'     => 'Kata klien',
            'testimonials_subtitle'  => 'Rata-rata kepuasan 4,7 dari 5, dari 3 klien yang mengisi penilaian.',
            'contact_title'          => 'Ngobrol, yuk',
            'contact_subtitle'       => 'Cara tercepat menghubungi kami adalah WhatsApp.',
            'order_title'            => 'Form pemesanan',
            'order_subtitle'         => 'Kami hubungi lewat WhatsApp untuk konfirmasi harga dan jadwal. Belum ada pembayaran di tahap ini.',
            'home_steps'             => [
                ['title' => '1. Kirim brief', 'text' => 'Warna, gaya visual, teks utama, dan deadline. Lewat form, WhatsApp, atau DM.'],
                ['title' => '2. Sepakati harga', 'text' => 'DP minimal 50% untuk paket event dan pesanan bernilai besar.'],
                ['title' => '3. Cek draf', 'text' => 'Keunikan diperiksa tim QC. Maksimal 3 revisi mayor; konfirmasi draf dalam 1×24 jam.'],
                ['title' => '4. Terima file', 'text' => 'File resolusi tinggi dikirim setelah pelunasan.'],
            ],
            'about_team'             => [
                ['name' => 'Fakhriza Alwi', 'initials' => 'FA', 'role' => 'Pemilik. Brief, harga, jadwal, dan serah terima.'],
                ['name' => 'Ifan Nur F.', 'initials' => 'IN', 'role' => 'Bendahara. Keuangan dan arsip pesanan.'],
                ['name' => 'Fadila Syifa A.', 'initials' => 'FS', 'role' => 'Desainer. Poster, logo, banner, desain UMKM.'],
                ['name' => 'Della Agnesica P.', 'initials' => 'DA', 'role' => 'Desainer. CV, ID card, lanyard, atribut event.'],
                ['name' => 'Ronggo Nur M.', 'initials' => 'RN', 'role' => 'Marketing dan quality control.'],
            ],
            'how_steps'              => [
                ['title' => 'Hubungi kami', 'text' => 'Isi form, chat WhatsApp, atau DM Instagram.'],
                ['title' => 'Isi brief', 'text' => 'Referensi warna, gaya visual, teks utama, dan deadline. Brief disetujui sebelum desain dimulai.'],
                ['title' => 'Sepakati harga', 'text' => 'Termasuk pilihan express bila deadline mepet.'],
                ['title' => 'Bayar DP', 'text' => 'Minimal 50% untuk paket event dan pesanan bernilai besar.'],
                ['title' => 'Desain dikerjakan', 'text' => 'Desainer mengerjakan, lalu quality control memeriksa keunikannya.'],
                ['title' => 'Revisi', 'text' => 'Maksimal 3 revisi mayor. Mohon konfirmasi draf dalam 1×24 jam.'],
                ['title' => 'Pelunasan dan file final', 'text' => 'File resolusi tinggi dikirim setelah pelunasan.'],
            ],
        ];
    }

    public static function default(string $key): mixed
    {
        return self::defaults()[$key] ?? null;
    }

    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, fn () => DB::table('site_contents')->pluck('value', 'key')->all());
    }

    public static function has(string $key): bool
    {
        return array_key_exists($key, self::all());
    }

    public static function get(string $key): ?string
    {
        return self::all()[$key] ?? null;
    }

    /** @param array<string, string|null> $values */
    public static function setMany(array $values): void
    {
        DB::transaction(function () use ($values) {
            foreach ($values as $key => $value) {
                $exists = DB::table('site_contents')->where('key', $key)->exists();
                $exists
                    ? DB::table('site_contents')->where('key', $key)->update(['value' => $value, 'updated_at' => now()])
                    : DB::table('site_contents')->insert(['key' => $key, 'value' => $value, 'created_at' => now(), 'updated_at' => now()]);
            }
        });
        Cache::forget(self::CACHE_KEY);
    }

    public static function clearCache(): void
    {
        Cache::forget(self::CACHE_KEY);
    }
}
