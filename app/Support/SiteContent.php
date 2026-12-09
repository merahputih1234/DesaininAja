<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Konten situs di tabel site_contents (key, value), di-cache sampai diubah admin. */
final class SiteContent
{
    public const KEYS = ['whatsapp', 'instagram', 'email', 'city', 'about_text'];

    private const CACHE_KEY = 'site_contents.all';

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
}
