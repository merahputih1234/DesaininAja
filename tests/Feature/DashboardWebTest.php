<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class DashboardWebTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_guests_are_redirected_from_dashboards(): void
    {
        $this->get('/login')->assertOk()->assertSee('Kembali ke website utama')->assertSee(route('public.home'), false);
        $this->get('/admin')->assertRedirect('/login');
        $this->get('/bendahara')->assertRedirect('/login');
        $this->get('/karyawan')->assertRedirect('/login');
    }

    public function test_authenticated_admin_visiting_login_is_redirected_to_admin_dashboard(): void
    {
        $this->admin()->get('/login')
            ->assertRedirect(route('dashboard.admin'));
    }

    public function test_authenticated_admin_sees_dashboard_link_on_public_site(): void
    {
        $this->admin()->get('/')
            ->assertOk()
            ->assertSee(route('dashboard.admin'), false)
            ->assertSeeText('Dashboard tim')
            ->assertDontSeeText('Login tim');
    }

    public function test_admin_sees_admin_dashboard_and_is_blocked_from_other_role_dashboards(): void
    {
        $this->admin()->get('/admin')
            ->assertOk()
            ->assertSee('Dashboard Admin')
            ->assertSee('Saldo kas')
            ->assertSee('Pendapatan bulan ini')
            ->assertSee('Pendapatan 7 hari')
            ->assertSee('Website utama');

        $this->admin()->get('/bendahara')->assertForbidden();
        $this->admin()->get('/karyawan')->assertForbidden();
    }

    public function test_bendahara_sees_bendahara_dashboard_and_is_blocked_from_other_role_dashboards(): void
    {
        $this->as('ifan@desaininaja.com')->get('/bendahara')
            ->assertOk()
            ->assertSee('Dashboard Bendahara')
            ->assertSee('Saldo kas')
            ->assertSee('Pengeluaran bulan ini');

        $this->as('ifan@desaininaja.com')->get('/admin')->assertForbidden();
        $this->as('ifan@desaininaja.com')->get('/karyawan')->assertForbidden();
    }

    public function test_karyawan_sees_only_assigned_orders_and_never_sees_company_ledger(): void
    {
        $fadila = User::where('email', 'fadila@desaininaja.com')->firstOrFail();
        $della = User::where('email', 'della@desaininaja.com')->firstOrFail();

        $fadilaEmp = Employee::where('user_id', $fadila->id)->firstOrFail();
        $dellaEmp = Employee::where('user_id', $della->id)->firstOrFail();

        $ownOrder = $this->createOrder(['designer_id' => $fadilaEmp->id]);
        $otherOrder = $this->createOrder(['designer_id' => $dellaEmp->id]);
        session()->forget('status');

        $this->as('fadila@desaininaja.com')->get('/karyawan')
            ->assertOk()
            ->assertSee($ownOrder->order_no)
            ->assertDontSee($otherOrder->order_no)
            ->assertDontSee('Saldo kas')
            ->assertDontSee('Pendapatan bulan ini');

        $this->as('fadila@desaininaja.com')->get('/admin')->assertForbidden();
        $this->as('fadila@desaininaja.com')->get('/bendahara')->assertForbidden();
    }
}
