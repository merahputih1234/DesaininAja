<?php

namespace Tests\Unit;

use App\Services\QrisService;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QrisServiceTest extends TestCase
{
    private QrisService $qris;

    protected function setUp(): void
    {
        parent::setUp();
        $this->qris = new QrisService();
    }

    public function test_default_static_qris_is_valid_and_parsed_correctly(): void
    {
        $static = QrisService::DEFAULT_STATIC_QRIS;
        $validation = $this->qris->validateQRIS($static);

        $this->assertTrue($validation['valid'], implode('; ', $validation['errors']));

        $parsed = $this->qris->parseQRIS($static);
        $this->assertSame('static', $parsed['method']);
        $this->assertSame('GENTO PROJECT, Otomotif', $parsed['merchantName']);
        $this->assertSame('BANYUMAS', $parsed['merchantCity']);
        $this->assertSame('ID', $parsed['countryCode']);
        $this->assertSame('360', $parsed['currency']);
        $this->assertSame('191A', $parsed['crc']);
    }

    public function test_invalid_qris_strings_fail_validation(): void
    {
        $this->assertFalse($this->qris->validateQRIS('')['valid']);
        $this->assertFalse($this->qris->validateQRIS('123456')['valid']);

        // Rusak CRC (ganti 4 karakter terakhir)
        $badCrc = substr(QrisService::DEFAULT_STATIC_QRIS, 0, -4) . '0000';
        $res = $this->qris->validateQRIS($badCrc);
        $this->assertFalse($res['valid']);
        $this->assertNotEmpty($res['errors']);
    }

    public function test_convert_qris_injects_dynamic_tag_amount_and_valid_crc(): void
    {
        $dynamic = $this->qris->convertQRIS(QrisService::DEFAULT_STATIC_QRIS, 50000);

        $this->assertTrue($this->qris->validateQRIS($dynamic)['valid']);
        $this->assertStringContainsString('010212', $dynamic);
        $this->assertStringContainsString('5405500005802ID', $dynamic);

        $parsed = $this->qris->parseQRIS($dynamic);
        $this->assertSame('dynamic', $parsed['method']);
        $this->assertSame('50000', $parsed['amount']);
        $this->assertNull($parsed['tipIndicator']);
    }

    public function test_convert_qris_supports_fixed_and_percentage_fees(): void
    {
        $fixed = $this->qris->convertQRIS(QrisService::DEFAULT_STATIC_QRIS, 50000, [
            'type'  => 'fixed',
            'value' => 2500,
        ]);
        $this->assertTrue($this->qris->validateQRIS($fixed)['valid']);
        $parsedFixed = $this->qris->parseQRIS($fixed);
        $this->assertSame('fixed', $parsedFixed['tipIndicator']);
        $this->assertSame('2500', $parsedFixed['tipFixed']);

        $pct = $this->qris->convertQRIS(QrisService::DEFAULT_STATIC_QRIS, 50000, [
            'type'  => 'percentage',
            'value' => 1.5,
        ]);
        $this->assertTrue($this->qris->validateQRIS($pct)['valid']);
        $parsedPct = $this->qris->parseQRIS($pct);
        $this->assertSame('percentage', $parsedPct['tipIndicator']);
        $this->assertSame('1.5', $parsedPct['tipPercentage']);
    }

    public function test_convert_qris_rejects_non_positive_amount(): void
    {
        $this->expectException(InvalidArgumentException::class);
        $this->qris->convertQRIS(QrisService::DEFAULT_STATIC_QRIS, 0);
    }
}
