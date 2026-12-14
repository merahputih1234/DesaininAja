<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderRequest;
use App\Models\User;
use App\Services\PaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class AdminDashboardApiTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_admin_stats_requires_authentication(): void
    {
        $this->getJson('/api/v1/admin/dashboard')->assertUnauthorized();
        $this->getJson('/api/v1/admin/stats')->assertUnauthorized();
    }

    public function test_admin_stats_forbids_non_admin_roles(): void
    {
        foreach (['fadila@desaininaja.com', 'ifan@desaininaja.com'] as $email) {
            Sanctum::actingAs($this->user($email), ['*']);
            $this->getJson('/api/v1/admin/dashboard')->assertForbidden();
            $this->getJson('/api/v1/admin/stats')->assertForbidden();
        }
    }

    public function test_admin_dashboard_returns_dynamic_card_counts(): void
    {
        $this->createOrder();
        app('auth')->forgetGuards();

        OrderRequest::create([
            'request_no' => 'REQ-TEST-001',
            'name' => 'Budi',
            'whatsapp' => '081234567890',
            'customer_type' => 'umkm',
            'brief' => 'Desain logo baru',
            'status' => 'baru',
        ]);

        Sanctum::actingAs($this->user('fakhriza@desaininaja.com'), ['*']);

        $this->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertExactJson([
                'ordersRunning' => Order::whereNotIn('status', ['selesai', 'dibatalkan'])->count(),
                'newRequests' => OrderRequest::where('status', 'baru')->count(),
            ]);
    }

    public function test_admin_stats_returns_summary_metrics(): void
    {
        $order = $this->createOrder();
        app(PaymentService::class)->record($order, [
            'type' => 'dp',
            'amount' => 25000,
            'method' => 'transfer',
            'received_at' => today()->toDateString(),
        ], $this->user('fakhriza@desaininaja.com'));
        app('auth')->forgetGuards();

        Sanctum::actingAs($this->user('fakhriza@desaininaja.com'), ['*']);

        $this->getJson('/api/v1/admin/stats')
            ->assertOk()
            ->assertExactJson([
                'total_users' => User::count(),
                'total_orders' => Order::count(),
                'pending_orders' => Order::whereNotIn('status', ['selesai', 'dibatalkan'])->count(),
                'revenue_today' => 25000,
            ]);
    }
}
