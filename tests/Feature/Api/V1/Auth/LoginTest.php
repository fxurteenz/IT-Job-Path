<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Models\Company;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    public function test_admin_can_remember_login(): void
    {
        $user = User::factory()->admin()->create();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password', 'remember' => true])
            ->assertOk()
            ->assertCookie(Auth::guard('web')->getRecallerName())
            ->assertJsonPath('data.company', null)
            ->assertJsonMissingPath('data.token');
        $this->assertAuthenticatedAs($user, 'web');
    }

    public static function statuses(): array
    {
        return [['pending'], ['approved'], ['rejected']];
    }

    #[DataProvider('statuses')]
    public function test_login_and_me_match_for_every_company_status(string $status): void
    {
        $company = Company::factory()->create(['status' => $status, 'rejection_reason' => $status === 'rejected' ? 'ข้อมูลไม่ครบ' : null]);
        $user = User::factory()->employer($company)->create();
        $response = $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()
            ->assertJsonPath('data.company.slug', $company->slug)
            ->assertJsonPath('data.company.status.value', $status)
            ->assertJsonPath('data.company.rejection_reason', $company->rejection_reason);
        $this->getJson('/api/v1/auth/me')
            ->assertExactJson(['data' => $response->json('data')]);
    }

    public function test_invalid_credentials_and_disabled_accounts(): void
    {
        $user = User::factory()->create();
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'wrong'])
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'อีเมลหรือรหัสผ่านไม่ถูกต้อง');
        $user->update(['is_active' => false]);
        $this->postJson('/api/v1/auth/login', ['email' => $user->email, 'password' => 'password'])
            ->assertUnprocessable();
        $this->assertGuest('web');
    }

    public function test_stateful_post_requires_csrf_when_verification_is_enabled(): void
    {
        $this->app['env'] = 'local';
        $this->postJson('/api/v1/auth/login')
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');
    }

    public function test_missing_spa_session(): void
    {
        $this->withHeader('Origin', 'https://outside.invalid')->postJson('/api/v1/auth/login')
            ->assertStatus(419)
            ->assertJsonPath('code', 'CSRF_MISMATCH');
    }
}
