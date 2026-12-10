<?php

namespace Tests\Feature\Concerns;

use App\Models\Order;
use App\Models\User;
use App\Services\LedgerService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait BuildsOrders
{
    private function user(string $email): User
    {
        return User::where('email', $email)->firstOrFail();
    }

    private function as(string $email): static
    {
        return $this->actingAs($this->user($email));
    }

    private function admin(): static
    {
        return $this->as('fakhriza@desaininaja.test');
    }

    private function posterId(): int
    {
        return (int) DB::table('services')->where('name', 'Poster / Feeds Promosi UMKM')->value('id');
    }

    /** Pesanan baru Rp40.000, belum ada pembayaran. */
    private function createOrder(array $o = []): Order
    {
        $this->admin()->post('/pesanan', array_merge([
            '_once' => (string) Str::uuid(), 'customer_id' => '', 'new_name' => 'Warung Uji', 'new_phone' => '081234500001', 'new_segment' => 'umkm',
            'status' => 'menunggu_dp', 'deadline' => now()->addDays(3)->toDateString(), 'brief' => 'Poster promo menu.',
            'items' => [['service_id' => $this->posterId(), 'qty' => 1, 'unit_price' => 40000, 'description' => '']],
        ], $o))->assertSessionHasNoErrors();

        return Order::where('order_no', 'not like', 'DA-H-%')->latest('id')->firstOrFail();
    }

    private function payload(array $o = []): array
    {
        return array_merge(['_once' => (string) Str::uuid(), 'type' => 'dp', 'amount' => 20000, 'received_at' => now()->toDateString(), 'method' => 'tunai'], $o);
    }

    private function summary(): array
    {
        return app(LedgerService::class)->summary();
    }
}
