<?php

namespace Tests\Feature;

use App\Models\SecretaryApprovalRequest;
use App\Models\User;
use App\Support\SiteContent;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecretaryApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_secretary_can_read_admin_data_but_changes_wait_for_admin_approval(): void
    {
        $secretary = $this->userWithRole('sekretaris', 'secretary@example.test');
        $owner = User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();

        $this->get('/tentang')->assertOk()->assertSee($secretary->name);
        $this->actingAs($secretary)->get('/admin/akun')->assertOk();
        $this->actingAs($secretary)->get('/keuangan')->assertOk();
        $this->actingAs($secretary)->get('/pesanan')->assertOk();

        SiteContent::setMany(['about_title' => 'Judul Sebelum Persetujuan']);

        $this->actingAs($secretary)->post('/admin/konten/reset')->assertRedirect();
        $this->assertSame('Judul Sebelum Persetujuan', SiteContent::get('about_title'));

        $approval = SecretaryApprovalRequest::sole();
        $this->actingAs($secretary)
            ->post("/admin/persetujuan/{$approval->id}/setujui")
            ->assertForbidden();

        $this->actingAs($owner)
            ->get('/admin/persetujuan')
            ->assertOk()
            ->assertSee($secretary->name);
        $this->actingAs($owner)
            ->get("/admin/persetujuan/{$approval->id}")
            ->assertOk()
            ->assertSee('Rincian perubahan yang diminta');

        $this->actingAs($owner)
            ->post("/admin/persetujuan/{$approval->id}/setujui")
            ->assertRedirect(route('admin.approvals.index'));

        $this->assertSame('approved', $approval->fresh()->status);
        $this->assertFalse(SiteContent::has('about_title'));
        $this->assertDatabaseHas('audit_logs', [
            'user_id' => $secretary->id,
            'action' => 'site_contents.reset_texts',
        ]);
    }

    public function test_invalid_secretary_change_is_not_reported_as_approved(): void
    {
        $secretary = $this->userWithRole('sekretaris', 'invalid-secretary@example.test');
        $owner = User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();
        SiteContent::setMany(['city' => 'Purwokerto']);

        $this->actingAs($secretary)->put('/admin/konten', ['city' => ''])->assertRedirect();
        $approval = SecretaryApprovalRequest::sole();

        $response = $this->actingAs($owner)->post("/admin/persetujuan/{$approval->id}/setujui");
        $this->assertSame('failed', $approval->fresh()->status);
        $this->assertSame('Purwokerto', SiteContent::get('city'));
        $response->assertSessionHasErrors('approval');
    }

    public function test_admin_can_reject_a_secretary_change_without_applying_it(): void
    {
        $secretary = $this->userWithRole('sekretaris', 'rejected-secretary@example.test');
        $owner = User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();
        SiteContent::setMany(['about_title' => 'Judul Tetap']);

        $this->actingAs($secretary)->post('/admin/konten/reset')->assertRedirect();
        $approval = SecretaryApprovalRequest::sole();

        $this->actingAs($owner)
            ->post("/admin/persetujuan/{$approval->id}/tolak", ['review_note' => 'Perlu diperiksa lagi.'])
            ->assertRedirect(route('admin.approvals.index'));

        $approval->refresh();
        $this->assertSame('rejected', $approval->status);
        $this->assertSame($owner->id, $approval->reviewed_by);
        $this->assertSame('Perlu diperiksa lagi.', $approval->review_note);
        $this->assertSame('Judul Tetap', SiteContent::get('about_title'));
    }

    public function test_secretary_name_email_and_password_changes_wait_for_owner_approval(): void
    {
        $secretary = $this->userWithRole('sekretaris', 'profile-secretary@example.test');
        $owner = User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();
        $originalName = $secretary->name;

        $this->actingAs($secretary)->put('/akun-saya', [
            'name' => 'Nama Sekretaris Baru',
            'email' => 'secretary.updated@example.test',
            'current_password' => 'TemporaryPass123',
            'password' => 'UpdatedSecret456',
            'password_confirmation' => 'UpdatedSecret456',
        ])->assertRedirect();

        $this->assertSame($originalName, $secretary->fresh()->name);
        $this->assertSame('profile-secretary@example.test', $secretary->fresh()->email);
        $approval = SecretaryApprovalRequest::sole();

        $this->actingAs($owner)
            ->post("/admin/persetujuan/{$approval->id}/setujui")
            ->assertRedirect(route('admin.approvals.index'));

        $secretary->refresh();
        $this->assertSame('Nama Sekretaris Baru', $secretary->name);
        $this->assertSame('secretary.updated@example.test', $secretary->email);
        $this->assertTrue(Hash::check('UpdatedSecret456', $secretary->password));
        $this->assertSame('approved', $approval->fresh()->status);
        $this->assertSame($owner->id, $approval->fresh()->reviewed_by);
    }

    public function test_uploaded_file_is_restored_when_admin_approves_secretary_change(): void
    {
        Storage::fake('local');
        Storage::fake('public');

        $secretary = $this->userWithRole('sekretaris', 'file-secretary@example.test');
        $owner = User::where('email', 'fakhriza@desaininaja.com')->firstOrFail();
        $teamMember = User::where('email', 'della@desaininaja.com')->firstOrFail()->load(['role', 'employee']);

        $this->actingAs($secretary)->put("/admin/akun/{$teamMember->id}", [
            'name' => $teamMember->name,
            'email' => $teamMember->email,
            'role' => 'karyawan',
            'position' => $teamMember->employee->position,
            'phone' => $teamMember->employee->phone,
            'is_active' => '1',
            'photo' => $this->pngUpload(),
        ])->assertRedirect();

        $approval = SecretaryApprovalRequest::sole();
        $privatePath = $approval->files['photo']['path'];
        Storage::disk('local')->assertExists($privatePath);

        $this->actingAs($owner)
            ->post("/admin/persetujuan/{$approval->id}/setujui")
            ->assertRedirect(route('admin.approvals.index'));

        $avatarPath = $teamMember->fresh()->avatar_path;
        $this->assertNotNull($avatarPath);
        Storage::disk('public')->assertExists($avatarPath);
        Storage::disk('local')->assertMissing($privatePath);
    }

    private function userWithRole(string $role, string $email): User
    {
        $roleId = DB::table('roles')->where('name', $role)->value('id');

        return User::create([
            'role_id' => $roleId,
            'name' => 'Akun '.$role,
            'email' => $email,
            'password' => 'TemporaryPass123',
            'is_active' => true,
        ]);
    }

    private function pngUpload(): UploadedFile
    {
        $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);

        return UploadedFile::fake()->createWithContent('avatar.png', $content);
    }
}
