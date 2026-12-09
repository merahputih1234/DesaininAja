<?php

namespace Tests\Feature;

use App\Models\Order;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Concerns\SeedsDesaininaja;
use Tests\TestCase;

class ApiAccessTest extends TestCase
{
    use RefreshDatabase, SeedsDesaininaja;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAll();
    }

    private function orderId(string $no): int
    {
        return (int) Order::where('order_no', $no)->value('id');
    }

    public function test_unauthenticated_requests_get_401(): void
    {
        $this->getJson('/api/v1/finance/summary')->assertUnauthorized();
        $this->getJson('/api/v1/orders')->assertUnauthorized();
        $this->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_karyawan_cannot_see_finance(): void
    {
        foreach (['fadila', 'della', 'ronggo'] as $name) {
            Sanctum::actingAs($this->person($name));
            $this->getJson('/api/v1/finance/summary')->assertForbidden();
            $this->getJson('/api/v1/finance/transactions')->assertForbidden();
        }
    }

    public function test_bendahara_and_admin_can_see_finance_summary(): void
    {
        foreach (['ifan', 'fakhriza'] as $name) {
            Sanctum::actingAs($this->person($name));
            $this->getJson('/api/v1/finance/summary')
                ->assertOk()
                ->assertJsonPath('revenue', 607500)
                ->assertJsonPath('cash', 647500);
        }
    }

    public function test_karyawan_can_submit_expense_which_stays_pending(): void
    {
        Sanctum::actingAs($this->person('fadila'));

        $payload = [
            'category' => 'expense',
            'amount' => 25000,
            'transaction_date' => now()->toDateString(),
            'expense_category_id' => $this->expenseCategoryId('Kuota internet'),
            'description' => 'Kuota untuk kirim file',
        ];

        $this->postJson('/api/v1/finance/transactions', $payload, ['Idempotency-Key' => 'k-1'])
            ->assertCreated()
            ->assertJsonPath('status', 'pending');

        // kirim ulang dengan kunci sama -> tidak membuat baris baru
        $this->postJson('/api/v1/finance/transactions', $payload, ['Idempotency-Key' => 'k-1'])
            ->assertOk();

        $this->getJson('/api/v1/finance/my-submissions')->assertOk()->assertJsonCount(1, 'data');
    }

    public function test_karyawan_cannot_record_capital_or_approve(): void
    {
        Sanctum::actingAs($this->person('fadila'));

        $this->postJson('/api/v1/finance/transactions', [
            'category' => 'capital_in', 'amount' => 1000, 'transaction_date' => now()->toDateString(),
        ])->assertForbidden();
    }

    public function test_only_admin_can_approve_and_reverse(): void
    {
        Sanctum::actingAs($this->person('fadila'));
        $id = $this->postJson('/api/v1/finance/transactions', [
            'category' => 'expense', 'amount' => 5000, 'transaction_date' => now()->toDateString(),
            'expense_category_id' => $this->expenseCategoryId('Transportasi'),
        ])->assertCreated()->json('id');

        Sanctum::actingAs($this->person('ifan'));
        $this->postJson("/api/v1/finance/transactions/$id/approve")->assertForbidden();

        Sanctum::actingAs($this->person('fakhriza'));
        $this->postJson("/api/v1/finance/transactions/$id/approve")->assertOk()->assertJsonPath('status', 'approved');

        Sanctum::actingAs($this->person('ifan'));
        $this->postJson("/api/v1/finance/transactions/$id/reverse", ['reason' => 'x'])->assertForbidden();

        Sanctum::actingAs($this->person('fakhriza'));
        $this->postJson("/api/v1/finance/transactions/$id/reverse", ['reason' => 'salah catat'])->assertCreated();
        $this->postJson("/api/v1/finance/transactions/$id/reverse", ['reason' => 'lagi'])->assertStatus(422);
    }

    public function test_orders_are_scoped_per_role(): void
    {
        Sanctum::actingAs($this->person('fakhriza'));
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(10, 'data');

        Sanctum::actingAs($this->person('ifan'));
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(10, 'data');

        Sanctum::actingAs($this->person('fadila'));   // pesanan 1,2,3,5,8
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(5, 'data');

        Sanctum::actingAs($this->person('della'));    // pesanan 4,6,7,9
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(4, 'data');

        Sanctum::actingAs($this->person('ronggo'));   // tidak ditugaskan desain
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonCount(0, 'data');
    }

    public function test_karyawan_cannot_open_other_designers_order_and_never_sees_price(): void
    {
        Sanctum::actingAs($this->person('fadila'));

        $this->getJson('/api/v1/orders/' . $this->orderId('DA-H-04'))->assertForbidden(); // milik Della

        $this->getJson('/api/v1/orders/' . $this->orderId('DA-H-01'))
            ->assertOk()
            ->assertJsonMissingPath('total_price');

        Sanctum::actingAs($this->person('ifan'));
        $this->getJson('/api/v1/orders/' . $this->orderId('DA-H-01'))
            ->assertOk()
            ->assertJsonPath('total_price', 115000);
    }

    public function test_web_dashboards_are_role_protected(): void
    {
        $this->get('/admin')->assertRedirect(route('login'));

        $this->actingAs($this->person('ifan'))->get('/admin')->assertForbidden();
        $this->actingAs($this->person('fadila'))->get('/admin')->assertForbidden();
        $this->actingAs($this->person('fakhriza'))->get('/admin')->assertOk();
        $this->actingAs($this->person('ifan'))->get('/bendahara')->assertOk();
    }
}
