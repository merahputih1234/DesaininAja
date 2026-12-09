<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\SeedsDesaininaja;
use Tests\TestCase;

class AuthApiTest extends TestCase
{
    use RefreshDatabase, SeedsDesaininaja;

    private const PASS = 'Passw0rd-Tes-1';

    protected function setUp(): void
    {
        parent::setUp();
        $this->seedAll();
        $this->setPassword($this->person('ifan'), self::PASS);
    }

    private function login(string $pass = self::PASS)
    {
        return $this->postJson('/api/v1/auth/login', [
            'email' => 'ifan@desaininaja.test', 'password' => $pass, 'device_name' => 'tes',
        ]);
    }

    public function test_login_returns_token_that_works(): void
    {
        $res = $this->login()->assertOk()->assertJsonPath('user.role', 'bendahara');
        $token = $res->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')
            ->assertOk()->assertJsonPath('email', 'ifan@desaininaja.test');
    }

    public function test_wrong_password_is_rejected(): void
    {
        $this->login('salah-total')->assertStatus(422);
    }

    public function test_inactive_account_cannot_login(): void
    {
        $this->person('ifan')->forceFill(['is_active' => false])->save();
        $this->login()->assertStatus(422);
    }

    public function test_logout_revokes_token(): void
    {
        $token = $this->login()->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/auth/logout')->assertOk();

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->getJson('/api/v1/me')->assertUnauthorized();
    }

    public function test_change_password_requires_current_and_revokes_other_tokens(): void
    {
        $tokenA = $this->login()->json('token');
        $tokenB = $this->login()->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenA)->postJson('/api/v1/me/password', [
            'current_password' => 'bukan-itu',
            'password' => 'KataSandi-Baru-9', 'password_confirmation' => 'KataSandi-Baru-9',
        ])->assertStatus(422);

        $this->app['auth']->forgetGuards();
        $this->withToken($tokenA)->postJson('/api/v1/me/password', [
            'current_password' => self::PASS,
            'password' => 'KataSandi-Baru-9', 'password_confirmation' => 'KataSandi-Baru-9',
        ])->assertOk();

        // token perangkat lain dicabut, token yang dipakai tetap hidup
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenB)->getJson('/api/v1/me')->assertUnauthorized();
        $this->app['auth']->forgetGuards();
        $this->withToken($tokenA)->getJson('/api/v1/me')->assertOk();

        $this->login()->assertStatus(422);               // sandi lama tidak berlaku
        $this->login('KataSandi-Baru-9')->assertOk();    // sandi baru berlaku
    }

    public function test_weak_new_password_is_rejected(): void
    {
        $token = $this->login()->json('token');

        $this->app['auth']->forgetGuards();
        $this->withToken($token)->postJson('/api/v1/me/password', [
            'current_password' => self::PASS,
            'password' => 'pendek1', 'password_confirmation' => 'pendek1',
        ])->assertStatus(422);
    }
}
