<?php

namespace App\Services;

use InvalidArgumentException;

/**
 * Engine QRIS Dinamis berbasis algoritma EMVCo / verssache/qris-dinamis.
 * Mengonversi QRIS statis (tag 01 = 11) menjadi QRIS dinamis (tag 01 = 12)
 * dengan menyisipkan nominal transaksi (tag 54), biaya layanan opsional (tag 55-57),
 * dan menghitung ulang checksum CRC16-CCITT (tag 63).
 */
class QrisService
{
    public const DEFAULT_STATIC_QRIS = '00020101021126610014COM.GO-JEK.WWW01189360091433688927850210G3688927850303UMI51440014ID.CO.QRIS.WWW0215ID10253696501440303UMI5204753853033605802ID5923GENTO PROJECT, Otomotif6008BANYUMAS61055314662070703A016304191A';

    private const TAG_NAMES = [
        '00' => 'Payload Format Indicator',
        '01' => 'Point of Initiation Method',
        '02' => 'Visa',
        '03' => 'Mastercard',
        '04' => 'Mastercard',
        '15' => 'Visa',
        '52' => 'Merchant Category Code',
        '53' => 'Transaction Currency',
        '54' => 'Transaction Amount',
        '55' => 'Tip or Convenience Indicator',
        '56' => 'Value of Convenience Fee (Fixed)',
        '57' => 'Value of Convenience Fee (%)',
        '58' => 'Country Code',
        '59' => 'Merchant Name',
        '60' => 'Merchant City',
        '61' => 'Postal Code',
        '62' => 'Additional Data Field',
        '63' => 'CRC',
    ];

    /**
     * Hitung CRC16-CCITT (polinomial 0x1021, nilai awal 0xFFFF) uppercase 4 hex.
     */
    public function calculateCRC16(string $str): string
    {
        $crc = 0xFFFF;
        $len = strlen($str);

        for ($i = 0; $i < $len; $i++) {
            $crc ^= ord($str[$i]) << 8;
            for ($j = 0; $j < 8; $j++) {
                if ($crc & 0x8000) {
                    $crc = (($crc << 1) ^ 0x1021) & 0xFFFF;
                } else {
                    $crc = ($crc << 1) & 0xFFFF;
                }
            }
        }

        return strtoupper(str_pad(dechex($crc & 0xFFFF), 4, '0', STR_PAD_LEFT));
    }

    /**
     * Parse string TLV EMVCo menjadi array terstruktur.
     *
     * @return array<int, array{tag: string, name: string, length: int, value: string, children?: array}>
     */
    public function parseTLV(string $data): array
    {
        $elements = [];
        $pos = 0;
        $totalLen = strlen($data);

        while ($pos < $totalLen) {
            if ($pos + 4 > $totalLen) {
                break;
            }

            $tag = substr($data, $pos, 2);
            $lenStr = substr($data, $pos + 2, 2);
            if (! ctype_digit($lenStr)) {
                break;
            }
            $length = (int) $lenStr;

            if ($pos + 4 + $length > $totalLen) {
                break;
            }

            $value = substr($data, $pos + 4, $length);
            $tagNum = ctype_digit($tag) ? (int) $tag : -1;
            $name = self::TAG_NAMES[$tag]
                ?? ($tagNum >= 26 && $tagNum <= 51 ? 'Merchant Account Information' : "Unknown ({$tag})");

            $element = [
                'tag'    => $tag,
                'name'   => $name,
                'length' => $length,
                'value'  => $value,
            ];

            if (($tagNum >= 26 && $tagNum <= 51) || $tag === '62') {
                $element['children'] = $this->parseTLV($value);
            }

            $elements[] = $element;
            $pos += 4 + $length;
        }

        return $elements;
    }

    /**
     * Validasi struktur dan CRC16 string QRIS.
     *
     * @return array{valid: bool, errors: array<int, string>}
     */
    public function validateQRIS(string $qrisString): array
    {
        $errors = [];
        $str = trim($qrisString);

        if ($str === '') {
            return ['valid' => false, 'errors' => ['String QRIS kosong.']];
        }

        if (! str_starts_with($str, '000201')) {
            $errors[] = 'QRIS harus diawali Payload Format Indicator "000201".';
        }

        if (strlen($str) < 20) {
            $errors[] = 'String QRIS terlalu pendek.';

            return ['valid' => false, 'errors' => $errors];
        }

        $dataWithoutCRC = substr($str, 0, -4);
        $declaredCRC = strtoupper(substr($str, -4));
        $calculatedCRC = $this->calculateCRC16($dataWithoutCRC);

        if ($declaredCRC !== $calculatedCRC) {
            $errors[] = "Checksum CRC tidak cocok (seharusnya {$calculatedCRC}, tertulis {$declaredCRC}).";
        }

        $elements = $this->parseTLV($str);
        if ($elements === []) {
            $errors[] = 'Gagal membaca struktur TLV QRIS.';

            return ['valid' => false, 'errors' => $errors];
        }

        $byTag = [];
        foreach ($elements as $el) {
            $byTag[$el['tag']] = $el;
        }

        $requiredTags = [
            '00' => 'Payload Format Indicator',
            '01' => 'Point of Initiation Method',
            '52' => 'Merchant Category Code',
            '53' => 'Transaction Currency',
            '58' => 'Country Code',
            '59' => 'Merchant Name',
            '60' => 'Merchant City',
            '63' => 'CRC',
        ];

        foreach ($requiredTags as $tag => $label) {
            if (! array_key_exists($tag, $byTag)) {
                $errors[] = "Tag wajib {$tag} ({$label}) tidak ditemukan.";
            }
        }

        if (isset($byTag['01']) && ! in_array($byTag['01']['value'], ['11', '12'], true)) {
            $errors[] = 'Point of Initiation Method (tag 01) harus bernilai "11" atau "12".';
        }

        $hasMerchant = false;
        foreach ($elements as $el) {
            if (ctype_digit($el['tag'])) {
                $n = (int) $el['tag'];
                if ($n >= 26 && $n <= 51) {
                    $hasMerchant = true;
                    break;
                }
            }
        }
        if (! $hasMerchant) {
            $errors[] = 'Informasi akun merchant (tag 26-51) tidak ditemukan.';
        }

        return ['valid' => $errors === [], 'errors' => $errors];
    }

    /**
     * Ekstrak metadata penting dari string QRIS untuk ditampilkan di UI.
     *
     * @return array<string, mixed>
     */
    public function parseQRIS(string $qrisString): array
    {
        $raw = $this->parseTLV(trim($qrisString));
        $find = function (array $list, string $tag): ?array {
            foreach ($list as $item) {
                if ($item['tag'] === $tag) {
                    return $item;
                }
            }

            return null;
        };

        $methodValue = $find($raw, '01')['value'] ?? '11';
        $tipValue = $find($raw, '55')['value'] ?? null;
        $tipIndicator = match ($tipValue) {
            '01'    => 'prompt',
            '02'    => 'fixed',
            '03'    => 'percentage',
            default => null,
        };

        $merchantAccounts = [];
        foreach ($raw as $item) {
            $n = ctype_digit($item['tag']) ? (int) $item['tag'] : -1;
            if ($n >= 26 && $n <= 51 && ! empty($item['children'])) {
                $children = $item['children'];
                $merchantAccounts[] = [
                    'tag'              => $item['tag'],
                    'globallyUniqueId' => $find($children, '00')['value'] ?? '',
                    'merchantId'       => $find($children, '01')['value'] ?? ($find($children, '02')['value'] ?? null),
                    'merchantCriteria' => $find($children, '03')['value'] ?? null,
                ];
            }
        }

        return [
            'version'             => $find($raw, '00')['value'] ?? '01',
            'method'              => $methodValue === '12' ? 'dynamic' : 'static',
            'merchantAccountInfo' => $merchantAccounts,
            'merchantCategory'    => $find($raw, '52')['value'] ?? '',
            'currency'            => $find($raw, '53')['value'] ?? '360',
            'amount'              => $find($raw, '54')['value'] ?? null,
            'tipIndicator'        => $tipIndicator,
            'tipFixed'            => $find($raw, '56')['value'] ?? null,
            'tipPercentage'       => $find($raw, '57')['value'] ?? null,
            'countryCode'         => $find($raw, '58')['value'] ?? 'ID',
            'merchantName'        => $find($raw, '59')['value'] ?? '',
            'merchantCity'        => $find($raw, '60')['value'] ?? '',
            'postalCode'          => $find($raw, '61')['value'] ?? '',
            'crc'                 => $find($raw, '63')['value'] ?? '',
        ];
    }

    /**
     * Konversi QRIS statis menjadi QRIS dinamis dengan nominal dan biaya layanan opsional.
     *
     * @param  array{type: string, value: int|float|string}|null  $fee
     */
    public function convertQRIS(string $qrisString, int $amount, ?array $fee = null): string
    {
        $qrisString = trim($qrisString);
        $validation = $this->validateQRIS($qrisString);
        if (! $validation['valid']) {
            throw new InvalidArgumentException('QRIS statis tidak valid: ' . implode('; ', $validation['errors']));
        }
        if ($amount < 1) {
            throw new InvalidArgumentException('Nominal transaksi QRIS harus lebih dari 0.');
        }

        $elements = $this->parseTLV($qrisString);
        $managedTags = ['54', '55', '56', '57', '63'];
        $result = [];
        $amountInserted = false;

        $buildAmountAndFee = function () use ($amount, $fee): array {
            $inserted = [
                ['tag' => '54', 'value' => (string) $amount],
            ];

            $feeType = $fee['type'] ?? 'none';
            $feeVal = (float) ($fee['value'] ?? 0);

            if ($feeType === 'fixed' && $feeVal > 0) {
                $inserted[] = ['tag' => '55', 'value' => '02'];
                $inserted[] = ['tag' => '56', 'value' => (string) (int) round($feeVal)];
            } elseif ($feeType === 'percentage' && $feeVal > 0) {
                $formattedPct = rtrim(rtrim(number_format($feeVal, 2, '.', ''), '0'), '.');
                $inserted[] = ['tag' => '55', 'value' => '03'];
                $inserted[] = ['tag' => '57', 'value' => $formattedPct];
            }

            return $inserted;
        };

        foreach ($elements as $el) {
            if (in_array($el['tag'], $managedTags, true)) {
                continue;
            }

            if ($el['tag'] === '01') {
                $result[] = ['tag' => '01', 'value' => '12'];
                continue;
            }

            if ($el['tag'] === '58' && ! $amountInserted) {
                foreach ($buildAmountAndFee() as $extra) {
                    $result[] = $extra;
                }
                $amountInserted = true;
            }

            $result[] = $el;
        }

        if (! $amountInserted) {
            foreach ($buildAmountAndFee() as $extra) {
                $result[] = $extra;
            }
        }

        $withoutCRC = $this->buildTLVString($result);
        $crcInput = $withoutCRC . '6304';

        return $crcInput . $this->calculateCRC16($crcInput);
    }

    /**
     * Hitung estimasi biaya layanan dan total yang dibayar pelanggan.
     *
     * @return array{base_amount: int, fee_type: string, fee_value: float, fee_amount: int, total_amount: int}
     */
    public function calculateTotals(int $baseAmount, string $feeType = 'none', float|int|string $feeValue = 0): array
    {
        $val = (float) $feeValue;
        $feeAmount = match ($feeType) {
            'fixed'      => $val > 0 ? (int) round($val) : 0,
            'percentage' => $val > 0 ? (int) round($baseAmount * $val / 100) : 0,
            default      => 0,
        };

        return [
            'base_amount'  => $baseAmount,
            'fee_type'     => $feeType,
            'fee_value'    => $val,
            'fee_amount'   => $feeAmount,
            'total_amount' => $baseAmount + $feeAmount,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $elements
     */
    private function buildTLVString(array $elements): string
    {
        $out = '';
        foreach ($elements as $el) {
            $value = isset($el['children'])
                ? $this->buildTLVString($el['children'])
                : (string) $el['value'];
            $length = str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT);
            $out .= $el['tag'] . $length . $value;
        }

        return $out;
    }
}
