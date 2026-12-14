<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\Feature\Concerns\BuildsOrders;
use Tests\TestCase;

class AdminStaffAccountTest extends TestCase
{
    use BuildsOrders, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_only_admin_can_access_and_manage_staff_accounts(): void
    {
        $fadila = $this->user('fadila@desaininaja.com');
        $ifan = $this->user('ifan@desaininaja.com');

        $this->get('/admin/akun')->assertRedirect('/login');

        foreach ([$ifan, $fadila] as $nonAdmin) {
            $this->actingAs($nonAdmin)->get('/admin/akun')->assertForbidden();
            $this->actingAs($nonAdmin)->get('/admin/akun/baru')->assertForbidden();
            $this->actingAs($nonAdmin)->post('/admin/akun', [])->assertForbidden();
            $this->actingAs($nonAdmin)->get("/admin/akun/{$fadila->id}/ubah")->assertForbidden();
            $this->actingAs($nonAdmin)->put("/admin/akun/{$fadila->id}", [])->assertForbidden();
        }

        $this->actingAs($this->user('fakhriza@desaininaja.com'))
            ->get('/admin/akun')
            ->assertOk()
            ->assertSee('Fadila Syifa A.')
            ->assertSee('Ifan Nur F.');
    }

    public function test_admin_can_create_karyawan_account_and_it_can_login(): void
    {
        $admin = $this->user('fakhriza@desaininaja.com');

        $this->actingAs($admin)->post('/admin/akun', [
            'name'                  => 'Nadia Putri',
            'email'                 => 'nadia@desaininaja.com',
            'role'                  => 'karyawan',
            'position'              => 'Ilustrator',
            'phone'                 => '081234567899',
            'is_active'             => '1',
            'password'              => 'NadiaRahasia2026',
            'password_confirmation' => 'NadiaRahasia2026',
        ])->assertRedirect('/admin/akun');

        $created = User::with(['role', 'employee'])->where('email', 'nadia@desaininaja.com')->firstOrFail();
        $this->assertSame('karyawan', $created->role->name);
        $this->assertTrue($created->is_active);
        $this->assertSame('Ilustrator', $created->employee?->position);
        $this->assertSame('6281234567899', $created->employee?->phone);

        // Muncul di dropdown desainer saat buat pesanan
        $this->actingAs($admin)->get('/pesanan/baru')->assertOk()->assertSee('Nadia Putri');

        // Akun karyawan baru bisa login
        $this->post('/logout');
        $this->post('/login', [
            'email'    => 'nadia@desaininaja.com',
            'password' => 'NadiaRahasia2026',
        ])->assertRedirect('/karyawan');
    }

    public function test_admin_can_edit_subordinate_account_reset_password_and_deactivate(): void
    {
        $admin = $this->user('fakhriza@desaininaja.com');
        $della = $this->user('della@desaininaja.com');
        $della->forceFill(['password' => Hash::make('LamaRahasia123')])->save();
        $della->createToken('android');

        // Edit tanpa mengubah password
        $this->actingAs($admin)->put("/admin/akun/{$della->id}", [
            'name'      => 'Della Agnesica Updated',
            'email'     => 'della.baru@desaininaja.com',
            'role'      => 'bendahara',
            'position'  => 'Desainer & Keuangan',
            'phone'     => '+6281998877665',
            'is_active' => '1',
        ])->assertRedirect('/admin/akun');

        $della->refresh()->load(['role', 'employee']);
        $this->assertSame('Della Agnesica Updated', $della->name);
        $this->assertSame('della.baru@desaininaja.com', $della->email);
        $this->assertSame('bendahara', $della->role->name);
        $this->assertSame('Desainer & Keuangan', $della->employee?->position);
        $this->assertSame('6281998877665', $della->employee?->phone);
        $this->assertTrue(Hash::check('LamaRahasia123', $della->password));

        // Reset password + nonaktifkan akun -> token dicabut
        $this->actingAs($admin)->put("/admin/akun/{$della->id}", [
            'name'                  => 'Della Agnesica Updated',
            'email'                 => 'della.baru@desaininaja.com',
            'role'                  => 'karyawan',
            'position'              => 'Desainer grafis',
            'phone'                 => '',
            'is_active'             => '0',
            'password'              => 'BaruRahasia2026',
            'password_confirmation' => 'BaruRahasia2026',
        ])->assertRedirect('/admin/akun');

        $della->refresh();
        $this->assertFalse($della->is_active);
        $this->assertTrue(Hash::check('BaruRahasia2026', $della->password));
        $this->assertCount(0, $della->tokens()->get());
    }

    public function test_admin_cannot_edit_admin_account_or_promote_subordinate_to_admin(): void
    {
        $admin = $this->user('fakhriza@desaininaja.com');
        $fadila = $this->user('fadila@desaininaja.com');

        $this->actingAs($admin)->get("/admin/akun/{$admin->id}/ubah")->assertForbidden();
        $this->actingAs($admin)->put("/admin/akun/{$admin->id}", [
            'name'      => 'Hack Admin',
            'email'     => 'fakhriza@desaininaja.com',
            'role'      => 'karyawan',
            'position'  => 'Owner',
            'is_active' => '1',
        ])->assertForbidden();

        $this->actingAs($admin)->post('/admin/akun', [
            'name'                  => 'Admin Ilegal',
            'email'                 => 'ilegal@desaininaja.com',
            'role'                  => 'admin',
            'position'              => 'Owner',
            'is_active'             => '1',
            'password'              => 'Rahasia20267',
            'password_confirmation' => 'Rahasia20267',
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->put("/admin/akun/{$fadila->id}", [
            'name'      => 'Fadila',
            'email'     => 'fadila@desaininaja.com',
            'role'      => 'admin',
            'position'  => 'Desainer grafis',
            'is_active' => '1',
        ])->assertSessionHasErrors('role');
    }
}
