<?php

namespace App\Support;

final class Site
{
    /** Nilai dari CMS (site_contents). Bila admin belum pernah menyimpan key itu, pakai .env/config. */
    public static function setting(string $key): ?string
    {
        if (SiteContent::has($key)) {
            $value = SiteContent::get($key);

            return $value === '' ? null : $value;
        }
        $fallback = config("desaininaja.$key");

        return $fallback === '' || $fallback === null ? null : (string) $fallback;
    }

    public static function rupiah(int|string|null $value): string
    {
        return $value === null || $value === '' ? '-' : 'Rp' . number_format((int) $value, 0, ',', '.');
    }

    public static function priceRange(int|string|null $min, int|string|null $max): string
    {
        if ($min === null || $min === '') {
            return 'Sesuai brief';
        }
        if ($max === null || $max === '' || (int) $max === (int) $min) {
            return self::rupiah($min);
        }

        return self::rupiah($min) . '–' . self::rupiah($max);
    }

    /** 0812..., +62812..., 62812... menjadi 62812... */
    public static function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';

        return str_starts_with($digits, '0') ? '62' . substr($digits, 1) : $digits;
    }

    public static function whatsappUrl(?string $text = null, ?string $number = null): ?string
    {
        $number = $number ?? self::setting('whatsapp');
        if ($number === null || $number === '') {
            return null;
        }

        return 'https://wa.me/' . self::normalizePhone($number) . ($text ? '?text=' . rawurlencode($text) : '');
    }

    public static function instagramUrl(): ?string
    {
        $handle = ltrim((string) self::setting('instagram'), '@');

        return $handle === '' ? null : 'https://instagram.com/' . $handle;
    }

    /** Deskripsi singkat layanan. Di Tahap 4B diganti kolom deskripsi yang bisa diedit admin. */
    public static function serviceBlurb(string $name): string
    {
        $n = strtolower($name);

        return match (true) {
            str_contains($n, 'poster'), str_contains($n, 'feed') => 'Poster promo, menu, dan feeds Instagram untuk usaha yang rutin berjualan online.',
            str_contains($n, 'cv') => 'CV yang terbaca sistem ATS, atau versi kreatif untuk lamaran di bidang desain dan media.',
            str_contains($n, 'event') => 'Satu paket kebutuhan acara: poster, feeds, ID card, lanyard, dan materi publikasi.',
            str_contains($n, 'banner'), str_contains($n, 'baliho') => 'Banner toko, baliho, dan atribut cetak dengan ukuran sesuai kebutuhan Anda.',
            default => 'Desain dikerjakan dari brief Anda dan bisa direvisi sampai tiga kali.',
        };
    }
}
