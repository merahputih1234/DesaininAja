<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_update_photo_and_whatsapp_immediately(): void
    {
        Storage::fake('public');

        $user = User::where('email', 'della@desaininaja.com')->firstOrFail()->load('employee');
        $secretaryRoleId = DB::table('roles')->where('name', 'sekretaris')->value('id');
        $user->forceFill(['role_id' => $secretaryRoleId])->save();
        Storage::disk('public')->put('avatars/old.png', $this->pngContents());
        $user->forceFill(['avatar_path' => 'avatars/old.png'])->save();

        $this->actingAs($user)->get('/akun-saya')->assertOk()->assertSee('Foto akun')->assertSee('Perubahan nama, email, dan kata sandi');

        $this->actingAs($user)->post('/akun-saya/foto', [
            'photo' => $this->pngUpload(),
        ])->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertNotSame('avatars/old.png', $user->avatar_path);
        Storage::disk('public')->assertExists($user->avatar_path);
        Storage::disk('public')->assertMissing('avatars/old.png');

        $this->actingAs($user)->post('/akun-saya/whatsapp', [
            'whatsapp' => '+6281234567890',
        ])->assertRedirect(route('profile.edit'));

        $user->refresh()->load('employee');
        $this->assertSame('6281234567890', $user->whatsapp);
        $this->assertSame('6281234567890', $user->employee->phone);
    }

    public function test_email_and_password_changes_require_current_password(): void
    {
        $user = User::where('email', 'della@desaininaja.com')->firstOrFail();
        $originalName = $user->name;
        $user->forceFill(['password' => Hash::make('CurrentPass123')])->save();
        $payload = [
            'name' => 'Della Agnesica Baru',
            'email' => 'della.baru@example.test',
            'password' => 'NewPassword456',
            'password_confirmation' => 'NewPassword456',
        ];

        $this->actingAs($user)
            ->put('/akun-saya', $payload)
            ->assertSessionHasErrors('current_password');

        $this->assertSame('della@desaininaja.com', $user->fresh()->email);
        $this->assertSame($originalName, $user->fresh()->name);

        $this->actingAs($user)->put('/akun-saya', $payload + [
            'current_password' => 'CurrentPass123',
        ])->assertRedirect(route('profile.edit'));

        $user->refresh();
        $this->assertSame('Della Agnesica Baru', $user->name);
        $this->assertSame('della.baru@example.test', $user->email);
        $this->assertTrue(Hash::check('NewPassword456', $user->password));
    }

    private function pngUpload(): UploadedFile
    {
        return UploadedFile::fake()->createWithContent('avatar.png', $this->pngContents());
    }

    private function pngContents(): string
    {
        return base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
    }
}
