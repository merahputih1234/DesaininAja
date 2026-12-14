<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\FinanceExcelExportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FinanceExportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    public function test_web_finance_supports_monthly_and_yearly_report_filters(): void
    {
        $admin = $this->user('fakhriza@desaininaja.com');

        // Bulanan Nov 2026: 7 transaksi historis Nov 2026 = Rp377.500
        $this->actingAs($admin)
            ->get('/keuangan?period=monthly&month=11&year=2026')
            ->assertOk()
            ->assertSee('Bulan November 2026')
            ->assertSee('Rp377.500', false)
            ->assertSee('TRX-H-03')
            ->assertDontSee('TRX-H-01'); // Okt 2026 tidak ikut

        // Tahunan 2026: Okt + Nov 2026 = Rp607.500
        $this->actingAs($admin)
            ->get('/keuangan?period=yearly&year=2026')
            ->assertOk()
            ->assertSee('Tahun 2026')
            ->assertSee('Rp607.500', false)
            ->assertSee('TRX-H-01')
            ->assertSee('TRX-H-09');
    }

    public function test_web_and_api_excel_export_respect_roles(): void
    {
        $this->get('/keuangan/export')->assertRedirect();
        $this->getJson('/api/v1/finance/export')->assertUnauthorized();

        $karyawan = $this->user('fadila@desaininaja.com');
        $this->actingAs($karyawan)->get('/keuangan/export')->assertForbidden();
        Sanctum::actingAs($karyawan, ['*']);
        $this->getJson('/api/v1/finance/export')->assertForbidden();

        app('auth')->forgetGuards();

        $bendahara = $this->user('ifan@desaininaja.com');
        $webRes = $this->actingAs($bendahara)
            ->get('/keuangan/export?period=monthly&month=11&year=2026')
            ->assertOk();
        $this->assertStringContainsString(
            'spreadsheetml.sheet',
            (string) $webRes->headers->get('Content-Type')
        );
        $this->assertStringContainsString(
            'Laporan_Keuangan_DesaininAja_2026-11.xlsx',
            (string) $webRes->headers->get('Content-Disposition')
        );

        Sanctum::actingAs($this->user('fakhriza@desaininaja.com'), ['*']);
        $apiRes = $this->get('/api/v1/finance/export?period=yearly&year=2026')
            ->assertOk();
        $this->assertStringStartsWith('PK', $apiRes->getContent());
        $this->assertStringContainsString(
            'Laporan_Keuangan_DesaininAja_2026.xlsx',
            (string) $apiRes->headers->get('Content-Disposition')
        );
    }

    public function test_excel_export_generates_valid_workbook_structure_for_all_monthly_yearly_and_empty(): void
    {
        $service = app(FinanceExcelExportService::class);

        // Semua periode (termasuk TRX-H-00, TRX-H-11, TRX-H-12)
        $all = $service->generate('all');
        $this->assertSame('Laporan_Keuangan_DesaininAja_Semua.xlsx', $all['filename']);
        $this->assertStringStartsWith("PK\x03\x04", $all['content']);

        // Bulanan Nov 2026
        $nov = $service->generate('monthly', 11, 2026);
        $this->assertSame('Laporan_Keuangan_DesaininAja_2026-11.xlsx', $nov['filename']);

        // Periode kosong (Januari 2025) tetap menghasilkan workbook valid tanpa error
        $empty = $service->generate('monthly', 1, 2025);
        $this->assertSame('Laporan_Keuangan_DesaininAja_2025-01.xlsx', $empty['filename']);
        $this->assertStringStartsWith("PK\x03\x04", $empty['content']);
    }
}
