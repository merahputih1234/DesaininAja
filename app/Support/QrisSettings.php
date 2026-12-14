<?php

namespace App\Support;

use App\Services\QrisService;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Pengaturan QRIS dinamis di tabel business_settings, di-cache sampai diubah admin. */
final class QrisSettings
{
    public const KEYS = [
        'qris_enabled',
        'qris_static_string',
        'qris_fee_type',
        'qris_fee_value',
        'qris_dp_percent',
        'qris_instructions',
    ];

    public const DEFAULT_INSTRUCTIONS = 'Buka aplikasi e-wallet atau mobile banking (GoPay, OVO, DANA, ShopeePay, BCA, BRI, Mandiri, dll), scan kode QRIS di atas, pastikan nominal serta nama merchant sesuai, lalu unggah bukti bayar di bawah ini.';

    private const CACHE_KEY = 'qris_settings.all';

    public static function all(): array
    {
        return Cache::rememberForever(self::CACHE_KEY, function () {
            $rows = DB::table('business_settings')
                ->whereIn('key', array_merge(self::KEYS, ['dp_percent']))
                ->pluck('value', 'key')
                ->all();

            return [
                'qris_enabled'       => $rows['qris_enabled'] ?? '1',
                'qris_static_string' => $rows['qris_static_string'] ?? QrisService::DEFAULT_STATIC_QRIS,
                'qris_fee_type'      => $rows['qris_fee_type'] ?? 'none',
                'qris_fee_value'     => $rows['qris_fee_value'] ?? '0',
                'qris_dp_percent'    => $rows['qris_dp_percent'] ?? ($rows['dp_percent'] ?? '50'),
                'qris_instructions'  => $rows['qris_instructions'] ?? self::DEFAULT_INSTRUCTIONS,
            ];
        });
    }

    public static function get(string $key, ?string $default = null): ?string
    {
        return self::all()[$key] ?? $default;
    }

    public static function enabled(): bool
    {
        return self::get('qris_enabled', '1') === '1';
    }

    public static function staticString(): string
    {
        return trim((string) self::get('qris_static_string', QrisService::DEFAULT_STATIC_QRIS));
    }

    public static function fee(): ?array
    {
        $type = (string) self::get('qris_fee_type', 'none');
        $val = (float) self::get('qris_fee_value', '0');

        if (! in_array($type, ['fixed', 'percentage'], true) || $val <= 0) {
            return null;
        }

        return ['type' => $type, 'value' => $val];
    }

    public static function dpPercent(): int
    {
        $pct = (int) self::get('qris_dp_percent', '50');

        return max(1, min(100, $pct));
    }

    public static function defaultDpAmount(int $totalPrice): int
    {
        if ($totalPrice <= 0) {
            return 0;
        }

        return (int) max(1, round($totalPrice * self::dpPercent() / 100));
    }

    public static function isReady(?QrisService $qris = null): bool
    {
        if (! self::enabled()) {
            return false;
        }
        $str = self::staticString();
        if ($str === '') {
            return false;
        }
        $qris ??= app(QrisService::class);

        return $qris->validateQRIS($str)['valid'];
    }

    /** @param array<string, string|null> $values */
    public static function setMany(array $values): void
    {
        DB::transaction(function () use ($values) {
            $now = now();
            foreach ($values as $key => $value) {
                $exists = DB::table('business_settings')->where('key', $key)->exists();
                if ($exists) {
                    DB::table('business_settings')->where('key', $key)->update([
                        'value' => $value, 'updated_at' => $now,
                    ]);
                } else {
                    DB::table('business_settings')->insert([
                        'key' => $key, 'value' => $value, 'created_at' => $now, 'updated_at' => $now,
                    ]);
                }
            }
            if (array_key_exists('qris_dp_percent', $values)) {
                $dpExists = DB::table('business_settings')->where('key', 'dp_percent')->exists();
                if ($dpExists) {
                    DB::table('business_settings')->where('key', 'dp_percent')->update([
                        'value' => $values['qris_dp_percent'], 'updated_at' => $now,
                    ]);
                }
            }
        });
        Cache::forget(self::CACHE_KEY);
    }
}
