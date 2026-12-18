<?php

namespace Tests\Feature;

use App\Enums\SkillLevel;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use App\Models\User;
use App\Support\ApiResponse;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ApiFoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware(['api', 'auth:sanctum', 'role:admin'])
            ->get('/api/v1/_test/admin-only', fn () => ApiResponse::success(['access' => 'granted']));

        Route::middleware('api')
            ->post('/api/v1/_test/validate', function (Request $request) {
                $validated = $request->validate([
                    'title' => ['required', 'string', 'min:3'],
                ], [
                    'title.required' => 'กรุณากรอกชื่อตำแหน่งงาน',
                ]);

                return ApiResponse::created($validated, 'บันทึกข้อมูลสำเร็จ');
            });
    }

    public function test_health_endpoint_returns_unified_data_envelope(): void
    {
        $response = $this->getJson('/api/v1/health');

        $response
            ->assertOk()
            ->assertJsonStructure([
                'data' => ['status', 'app', 'version', 'timestamp'],
            ])
            ->assertJsonPath('data.status', 'ok')
            ->assertJsonPath('data.version', 'v1');
    }

    public function test_unknown_api_route_returns_unified_not_found_error(): void
    {
        $response = $this->getJson('/api/v1/nope');

        $response
            ->assertNotFound()
            ->assertExactJson([
                'message' => 'ไม่พบข้อมูลหรือทรัพยากรที่ร้องขอ',
                'code' => 'NOT_FOUND',
            ]);
    }

    public function test_validation_exception_returns_unified_422_error_shape(): void
    {
        $response = $this->postJson('/api/v1/_test/validate', []);

        $response
            ->assertUnprocessable()
            ->assertJsonPath('code', 'VALIDATION_ERROR')
            ->assertJsonPath('errors.title.0', 'กรุณากรอกชื่อตำแหน่งงาน');
    }

    public function test_unauthenticated_api_request_returns_unified_401_error(): void
    {
        $response = $this->getJson('/api/v1/auth/me');

        $response
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'กรุณาเข้าสู่ระบบก่อนใช้งาน',
                'code' => 'UNAUTHENTICATED',
            ]);
    }

    public function test_ensure_role_middleware_enforces_roles_and_active_status(): void
    {
        $employer = User::factory()->employer()->create();
        $admin = User::factory()->admin()->create();
        $inactiveAdmin = User::factory()->admin()->create(['is_active' => false]);

        $this->actingAs($employer)
            ->getJson('/api/v1/_test/admin-only')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');

        $this->actingAs($inactiveAdmin)
            ->getJson('/api/v1/_test/admin-only')
            ->assertForbidden()
            ->assertJsonPath('code', 'FORBIDDEN');

        $this->actingAs($admin)
            ->getJson('/api/v1/_test/admin-only')
            ->assertOk()
            ->assertJsonPath('data.access', 'granted');
    }

    public function test_protected_web_portal_redirects_guest_to_login(): void
    {
        $this->get('/')->assertOk();
        $this->get('/job-roles')->assertOk();
        $this->get('/jobs')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/register/employer')->assertOk();

        $this->get('/employer')->assertRedirect('/login');
        $this->get('/admin')->assertRedirect('/login');
    }

    public function test_extra_metadata_preserves_existing_pagination_fields(): void
    {
        $page = new LengthAwarePaginator([], 0, 15, 1);
        $original = ApiResponse::paginated($page)->getData(true);
        $extended = ApiResponse::paginated($page, extraMeta: [
            'total' => 99,
            'status_counts' => ['all' => 0],
        ])->getData(true);

        $this->assertArrayNotHasKey('status_counts', $original['meta']);
        $original['meta']['status_counts'] = ['all' => 0];
        $this->assertSame($original, $extended);
    }

    public function test_phase_one_schema_seeder_and_model_relationships_work(): void
    {
        $this->seed(DatabaseSeeder::class);

        $admin = User::query()->where('email', 'admin@itjobpath.local')->firstOrFail();
        $employer = User::query()->where('email', 'hr@techcorp.local')->firstOrFail();
        $jobRole = JobRole::query()->approved()->where('slug', 'backend-developer')->firstOrFail();
        $skill = Skill::query()->approved()->where('slug', 'sql-relational-database')->firstOrFail();

        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertInstanceOf(Company::class, $employer->company);
        $this->assertCount(5, $skill->levelDescriptions);
        $this->assertSame(SkillLevel::Awareness, $skill->levelDescriptions->first()->level);

        $publishedBefore = JobPosting::query()->published()->count();
        $countedBefore = JobPosting::query()->countedInStats()->count();

        $posting = JobPosting::factory()->approved()->create([
            'company_id' => $employer->company_id,
            'job_role_id' => $jobRole->id,
            'created_by' => $employer->id,
            'reviewed_by' => $admin->id,
        ]);

        $posting->skills()->attach($skill->id, [
            'required_level' => SkillLevel::Intermediate->value,
            'is_required' => true,
        ]);

        $this->assertSame($publishedBefore + 1, JobPosting::query()->published()->count());
        $this->assertSame($countedBefore + 1, JobPosting::query()->countedInStats()->count());
        $this->assertSame(3, (int) $posting->skills()->firstOrFail()->pivot->required_level);
    }
}
