<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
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
            'name' => 'Nadia Putri',
            'email' => 'nadia@desaininaja.com',
            'role' => 'karyawan',
            'position' => 'Ilustrator',
            'phone' => '081234567899',
            'is_active' => '1',
            'password' => 'NadiaRahasia2026',
            'password_confirmation' => 'NadiaRahasia2026',
        ])->assertRedirect('/admin/akun');

        $created = User::with(['role', 'employee'])->where('email', 'nadia@desaininaja.com')->firstOrFail();
        $this->assertSame('karyawan', $created->role->name);
        $this->assertTrue($created->is_active);
        $this->assertSame('Ilustrator', $created->employee?->position);
        $this->assertSame('6281234567899', $created->employee?->phone);

        $this->actingAs($admin)->get('/admin/akun')->assertOk()->assertSee('Tim');

        // Muncul di dropdown desainer saat buat pesanan
        $this->actingAs($admin)->get('/pesanan/baru')->assertOk()->assertSee('Nadia Putri');

        // Akun karyawan baru bisa login
        $this->post('/logout');
        $this->post('/login', [
            'email' => 'nadia@desaininaja.com',
            'password' => 'NadiaRahasia2026',
        ])->assertRedirect('/karyawan');
    }

    public function test_admin_can_create_a_secretary_account(): void
    {
        $admin = $this->user('fakhriza@desaininaja.com');

        $this->actingAs($admin)->get('/admin/akun/baru')->assertOk()->assertSee('Sekretaris');

        $this->actingAs($admin)->post('/admin/akun', [
            'name' => 'Sekretaris Baru',
            'email' => 'sekretaris@desaininaja.com',
            'role' => 'sekretaris',
            'position' => 'Sekretaris',
            'is_active' => '1',
            'password' => 'Sekretaris12345',
            'password_confirmation' => 'Sekretaris12345',
        ])->assertRedirect('/admin/akun');

        $secretary = User::where('email', 'sekretaris@desaininaja.com')->firstOrFail();
        $this->assertTrue($secretary->hasRole('sekretaris'));
        $this->assertTrue($secretary->is_active);
    }

    public function test_admin_can_edit_subordinate_account_reset_password_and_deactivate(): void
    {
        $admin = $this->user('fakhriza@desaininaja.com');
        $della = $this->user('della@desaininaja.com');
        $della->forceFill(['password' => Hash::make('LamaRahasia123')])->save();
        $della->createToken('android');

        // Edit tanpa mengubah password
        $this->actingAs($admin)->put("/admin/akun/{$della->id}", [
            'name' => 'Della Agnesica Updated',
            'email' => 'della.baru@desaininaja.com',
            'role' => 'bendahara',
            'position' => 'Desainer & Keuangan',
            'phone' => '+6281998877665',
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
            'name' => 'Della Agnesica Updated',
            'email' => 'della.baru@desaininaja.com',
            'role' => 'karyawan',
            'position' => 'Desainer grafis',
            'phone' => '',
            'is_active' => '0',
            'password' => 'BaruRahasia2026',
            'password_confirmation' => 'BaruRahasia2026',
        ])->assertRedirect('/admin/akun');

        $della->refresh();
        $this->assertFalse($della->is_active);
        $this->assertTrue(Hash::check('BaruRahasia2026', $della->password));
        $this->assertCount(0, $della->tokens()->get());
    }

    public function test_admin_can_manage_other_admin_accounts_but_cannot_deactivate_self(): void
    {
        $admin = $this->user('fakhriza@desaininaja.com');
        $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
        $anotherAdmin = User::create([
            'role_id' => $adminRoleId,
            'name' => 'Admin Tambahan',
            'email' => 'another-admin@example.test',
            'password' => 'TemporaryPass123',
            'is_active' => true,
        ]);

        $this->actingAs($admin)->put("/admin/akun/{$anotherAdmin->id}", [
            'name' => 'Admin Lain',
            'email' => $anotherAdmin->email,
            'role' => 'admin',
            'is_active' => '1',
        ])->assertRedirect('/admin/akun');

        $this->assertSame('Admin Lain', $anotherAdmin->fresh()->name);

        $this->actingAs($admin)->put("/admin/akun/{$admin->id}", [
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'admin',
            'is_active' => '0',
        ])->assertSessionHasErrors('role');

        $this->assertTrue($admin->fresh()->is_active);
    }

    public function test_admin_can_change_a_team_account_photo(): void
    {
        Storage::fake('public');

        $admin = $this->user('fakhriza@desaininaja.com');
        $teamMember = $this->user('della@desaininaja.com')->load(['role', 'employee']);

        $this->actingAs($admin)->put("/admin/akun/{$teamMember->id}", [
            'name' => $teamMember->name,
            'email' => $teamMember->email,
            'role' => 'karyawan',
            'position' => $teamMember->employee->position,
            'phone' => $teamMember->employee->phone,
            'is_active' => '1',
            'photo' => $this->pngUpload(),
        ])->assertRedirect('/admin/akun');

        $avatarPath = $teamMember->fresh()->avatar_path;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);
    }

    public function test_admin_can_remove_team_and_admin_profile_photos(): void
    {
        Storage::fake('public');

        $admin = $this->user('fakhriza@desaininaja.com');
        $teamMember = $this->user('della@desaininaja.com')->load(['role', 'employee']);
        $adminRoleId = DB::table('roles')->where('name', 'admin')->value('id');
        $anotherAdmin = User::create([
            'role_id' => $adminRoleId,
            'name' => 'Admin Tambahan',
            'email' => 'another-admin@example.test',
            'password' => 'TemporaryPass123',
            'is_active' => true,
        ])->load('role');

        $accounts = [
            [$teamMember, 'karyawan', $teamMember->employee->position, 'avatars/team.png'],
            [$anotherAdmin, 'admin', null, 'avatars/admin.png'],
        ];

        foreach ($accounts as [$account, $role, $position, $photoPath]) {
            Storage::disk('public')->put($photoPath, 'existing-photo');
            $account->forceFill(['avatar_path' => $photoPath])->save();
        }

        $this->actingAs($admin)
            ->get("/admin/akun/{$teamMember->id}/ubah")
            ->assertOk()
            ->assertSee('Hapus foto profil saat menyimpan');

        foreach ($accounts as [$account, $role, $position, $photoPath]) {
            $this->actingAs($admin)->put("/admin/akun/{$account->id}", [
                'name' => $account->name,
                'email' => $account->email,
                'role' => $role,
                'position' => $position,
                'phone' => $account->whatsapp ?? $account->employee?->phone,
                'is_active' => '1',
                'remove_photo' => '1',
            ])->assertRedirect('/admin/akun');

            $this->assertNull($account->fresh()->avatar_path);
            Storage::disk('public')->assertMissing($photoPath);
        }
    }

    public function test_invalid_account_update_keeps_existing_profile_photo(): void
    {
        Storage::fake('public');

        $admin = $this->user('fakhriza@desaininaja.com');
        $teamMember = $this->user('della@desaininaja.com')->load('employee');
        $photoPath = 'avatars/della-existing.png';
        Storage::disk('public')->put($photoPath, 'existing-photo');
        $teamMember->forceFill(['avatar_path' => $photoPath])->save();

        $this->actingAs($admin)->put("/admin/akun/{$teamMember->id}", [
            'name' => $teamMember->name,
            'email' => $teamMember->email,
            'role' => 'karyawan',
            'position' => $teamMember->employee->position,
            'phone' => '12345',
            'is_active' => '1',
            'remove_photo' => '1',
        ])->assertSessionHasErrors('phone');

        $this->assertSame($photoPath, $teamMember->fresh()->avatar_path);
        Storage::disk('public')->assertExists($photoPath);
    }

    private function pngUpload(): UploadedFile
    {
        $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent('avatar.png', $content);
    }
}
