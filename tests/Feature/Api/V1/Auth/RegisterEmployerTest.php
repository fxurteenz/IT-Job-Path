<?php

namespace Tests\Feature\Api\V1\Auth;

use App\Actions\Auth\RegisterEmployer;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegisterEmployerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['sanctum.stateful' => ['localhost']]);
        $this->withHeader('Origin', 'http://localhost');
    }

    private function payload(): array
    {
        return ['company_name' => 'บริษัท ทดสอบ', 'name' => 'สมชาย', 'email' => 'hr@example.com', 'password' => 'password', 'password_confirmation' => 'password', 'contact_phone' => '021234567'];
    }

    public function test_registration_creates_approved_employer_without_login(): void
    {
        Cache::put('public_overview', 'stale');
        $data = $this->payload() + ['role' => 'admin', 'status' => 'approved', 'website' => 'https://example.com', 'description' => 'รายละเอียด'];
        $this->postJson('/api/v1/auth/register/employer', $data)
            ->assertCreated()
            ->assertJsonPath('data.role.value', 'employer')
            ->assertJsonPath('data.company.status.value', 'approved')
            ->assertJsonMissingPath('data.password');
        $this->assertFalse(Cache::has('public_overview'));
        $user = User::sole();
        $this->assertTrue(Hash::check('password', $user->password));
        $this->assertSame(Company::sole()->id, $user->company_id);
        $this->assertSame($data['website'], $user->company->website);
        $this->assertGuest('web');
        $this->postJson('/api/v1/auth/register/employer', $data)
            ->assertUnprocessable()
            ->assertJsonPath('errors.email.0', 'อีเมลนี้ถูกใช้งานในระบบแล้ว');
        $data['email'] = 'another@example.com';
        $this->postJson('/api/v1/auth/register/employer', $data)
            ->assertCreated();
        $this->assertCount(2, Company::pluck('slug')->unique());
    }

    public function test_validation_and_independent_limits(): void
    {
        $this->postJson('/api/v1/auth/register/employer', ['password' => 'password', 'password_confirmation' => 'wrong', 'website' => 'ftp://example.com'])
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.contact_phone.0', 'กรุณากรอกเบอร์โทรศัพท์ติดต่อ')
            ->assertJsonValidationErrors(['password', 'website', 'email']);
        for ($i = 1; $i < 5; $i++) {
            $this->postJson('/api/v1/auth/register/employer')
                ->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/register/employer')
            ->assertStatus(429)
            ->assertJsonPath('code', 'TOO_MANY_REQUESTS');
        for ($i = 0; $i < 10; $i++) {
            $this->postJson('/api/v1/auth/login')
                ->assertUnprocessable();
        }
        $this->postJson('/api/v1/auth/login')
            ->assertStatus(429);
    }

    public function test_failed_user_insert_rolls_back_company(): void
    {
        User::factory()->create(['email' => $this->payload()['email']]);
        try {
            app(RegisterEmployer::class)->execute($this->payload());
            $this->fail('Expected duplicate email');
        } catch (UniqueConstraintViolationException) {
            $this->assertDatabaseCount('companies', 0);
        }
    }
}
