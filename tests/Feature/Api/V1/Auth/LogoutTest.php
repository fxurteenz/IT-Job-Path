<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Tests\TestCase;

class LogoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_logout_ends_session(): void
    {
        $user = User::factory()->admin()->create();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk();
        $token = session()->token();
        $this->postJson('/api/v1/auth/logout')
            ->assertOk()
            ->assertExactJson(['data' => null, 'message' => 'ออกจากระบบเรียบร้อยแล้ว']);
        $this->assertNotSame($token, session()->token());
        $this->assertGuest('web');
        Auth::forgetGuards();
        $this->getJson('/api/v1/auth/me')
            ->assertUnauthorized();
    }

    public function test_guest_cannot_logout(): void
    {
        $this->postJson('/api/v1/auth/logout')
            ->assertUnauthorized()
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }
}
