<?php

namespace Database\Seeders;

use App\Actions\Analytics\RecalculateJobRoleStats;
use App\Enums\ApprovalStatus;
use App\Enums\EmploymentType;
use App\Enums\JobPostingStatus;
use App\Enums\WorkMode;
use App\Models\Company;
use App\Models\JobPosting;
use App\Models\JobRole;
use App\Models\Skill;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

class JobPostingSeeder extends Seeder
{
    /**
     * Seed realistic multi-discipline job postings across 18 months and recalculate monthly stats.
     */
    public function run(): void
    {
        if (JobRole::query()->doesntExist() || Skill::query()->doesntExist()) {
            $this->call(DatabaseSeeder::class);

            return;
        }

        mt_srand(20261216);

        $admin = User::query()->where('email', 'admin@itjobpath.local')->firstOrFail();

        $companies = Company::query()
            ->where('status', ApprovalStatus::Approved)
            ->with('users')
            ->get()
            ->keyBy('slug');

        $roles = JobRole::query()->canonical()->get()->keyBy('slug');
        $skills = Skill::query()->canonical()->get()->keyBy('slug');

        $roleConfigs = $this->roleConfigurations();
        $now = Carbon::now();

        foreach ($roleConfigs as $roleSlug => $config) {
            $role = $roles->get($roleSlug);

            if (! $role) {
                continue;
            }

            $companyPool = $config['companies'];
            $titles = $config['titles'];
            $total = count($titles);

            foreach ($titles as $index => $title) {
                $companySlug = $companyPool[$index % count($companyPool)];
                $company = $companies->get($companySlug);

                if (! $company) {
                    continue;
                }

                $employer = $company->users->first();

                // Spread approved_at across 0..16 months ago so 6m, 1y, and all filters differ meaningfully.
                $monthsAgo = $this->pickMonthsAgo($index, $total);
                $approvedAt = $now->copy()->subMonths($monthsAgo)->startOfMonth()->addDays(($index * 3) % 24 + 1);
                if ($approvedAt->greaterThan($now)) {
                    $approvedAt = $now->copy()->subDays(($index % 14) + 1);
                }
                $submittedAt = $approvedAt->copy()->subDays(2);

                $isClosed = $monthsAgo >= 7 && ($index % 3 === 0);
                $status = $isClosed ? JobPostingStatus::Closed : JobPostingStatus::Approved;

                $isInternship = str_contains($title, 'ฝึกงาน') || str_contains(strtolower($title), 'intern');
                $employmentType = $isInternship
                    ? EmploymentType::Internship
                    : $this->pickEmploymentType($index);

                $workMode = $config['work_modes'][$index % count($config['work_modes'])];
                $location = $config['locations'][$index % count($config['locations'])];

                [$salaryMin, $salaryMax] = $isInternship
                    ? [10000, 15000]
                    : $this->salaryRangeForIndex($config['salary_base'], $index);

                $posting = JobPosting::query()->updateOrCreate(
                    [
                        'company_id' => $company->id,
                        'job_role_id' => $role->id,
                        'title' => $title,
                    ],
                    [
                        'created_by' => $employer?->id,
                        'description' => $this->buildDescription($title, $role->name, $company->name),
                        'employment_type' => $employmentType,
                        'work_mode' => $workMode,
                        'location' => $location,
                        'salary_min' => $salaryMin,
                        'salary_max' => $salaryMax,
                        'positions' => ($index % 3) + 1,
                        'status' => $status,
                        'submitted_at' => $submittedAt,
                        'approved_at' => $approvedAt,
                        'reviewed_by' => $admin->id,
                        'rejection_reason' => null,
                        'closed_at' => $isClosed ? $approvedAt->copy()->addDays(45) : null,
                        'expires_at' => $isClosed ? null : $now->copy()->addMonths(2),
                    ],
                );

                $pivotData = $this->buildSkillPivotData(
                    $skills,
                    $config['skills'],
                    $isInternship,
                    $index,
                );

                $posting->skills()->sync($pivotData);
            }
        }

        $this->seedNonCountedPostings($companies, $roles, $skills, $admin);

        app(RecalculateJobRoleStats::class)->execute();
    }

    /**
     * Seed draft, pending, and rejected postings that must NOT be counted in skill analytics.
     *
     * @param  Collection<string, Company>  $companies
     * @param  Collection<string, JobRole>  $roles
     * @param  Collection<string, Skill>  $skills
     */
    private function seedNonCountedPostings($companies, $roles, $skills, User $admin): void
    {
        $techcorp = $companies->get('techcorp-thailand');
        $fintech = $companies->get('siam-fintech-solutions');
        $backendRole = $roles->get('backend-developer');
        $dataRole = $roles->get('data-analyst');

        if (! $techcorp || ! $fintech || ! $backendRole || ! $dataRole) {
            return;
        }

        JobPosting::query()
            ->where('title', 'Junior Data Analyst (รอแอดมินตรวจสอบ)')
            ->forceDelete();

        $allSkills = Skill::query()->get()->keyBy('slug');

        $nonCounted = [
            [
                'company' => $techcorp,
                'role' => $backendRole,
                'title' => 'Backend Developer (ฉบับร่างรอเพิ่มเติมรายละเอียด)',
                'status' => JobPostingStatus::Draft,
                'submitted_at' => null,
                'approved_at' => null,
                'reviewed_by' => null,
                'rejection_reason' => null,
                'skills' => ['php-laravel' => 3, 'sql-relational-database' => 3],
            ],
            [
                'company' => $fintech,
                'role' => $backendRole,
                'title' => 'Backend Developer (Laravel 13 Stack)',
                'status' => JobPostingStatus::Approved,
                'submitted_at' => now()->subHours(6),
                'approved_at' => now()->subHours(6),
                'reviewed_by' => null,
                'rejection_reason' => null,
                'skills' => ['sql-relational-database' => 3, 'unmapped-laravel-13' => 3],
            ],
            [
                'company' => $techcorp,
                'role' => $backendRole,
                'title' => 'Programmer (ข้อมูลไม่ครบถ้วน)',
                'status' => JobPostingStatus::Rejected,
                'submitted_at' => now()->subDays(3),
                'approved_at' => null,
                'reviewed_by' => $admin->id,
                'rejection_reason' => 'กรุณาระบุรายละเอียดขอบเขตงานและทักษะที่ต้องการให้ชัดเจนยิ่งขึ้น',
                'skills' => ['rest-api-design' => 2],
            ],
        ];

        foreach ($nonCounted as $item) {
            $employer = $item['company']->users->first();

            $posting = JobPosting::query()->updateOrCreate(
                [
                    'company_id' => $item['company']->id,
                    'job_role_id' => $item['role']->id,
                    'title' => $item['title'],
                ],
                [
                    'created_by' => $employer?->id,
                    'description' => $this->buildDescription($item['title'], $item['role']->name, $item['company']->name),
                    'employment_type' => EmploymentType::FullTime,
                    'work_mode' => WorkMode::Hybrid,
                    'location' => 'กรุงเทพมหานคร',
                    'salary_min' => 25000,
                    'salary_max' => 40000,
                    'positions' => 1,
                    'status' => $item['status'],
                    'submitted_at' => $item['submitted_at'],
                    'approved_at' => $item['approved_at'],
                    'reviewed_by' => $item['reviewed_by'],
                    'rejection_reason' => $item['rejection_reason'],
                    'closed_at' => null,
                    'expires_at' => null,
                ],
            );

            $pivotData = [];
            foreach ($item['skills'] as $slug => $level) {
                $skill = $allSkills->get($slug) ?? $skills->get($slug);
                if ($skill) {
                    $pivotData[$skill->id] = [
                        'raw_skill_name' => $skill->status === ApprovalStatus::Pending ? $skill->name : null,
                        'required_level' => $level,
                        'is_required' => true,
                    ];
                }
            }

            $posting->skills()->sync($pivotData);
        }
    }

    private function pickMonthsAgo(int $index, int $total): int
    {
        if ($index < (int) ceil($total * 0.45)) {
            return $index % 6; // 0..5 months ago (within 6m)
        }

        if ($index < (int) ceil($total * 0.8)) {
            return 6 + ($index % 6); // 6..11 months ago (within 1y)
        }

        return 12 + ($index % 5); // 12..16 months ago (older, only in 'all')
    }

    private function pickEmploymentType(int $index): EmploymentType
    {
        return match ($index % 10) {
            8 => EmploymentType::Contract,
            9 => EmploymentType::PartTime,
            default => EmploymentType::FullTime,
        };
    }

    /**
     * @return array{0: int, 1: int}
     */
    private function salaryRangeForIndex(int $base, int $index): array
    {
        $step = ($index % 4) * 5000;
        $min = $base + $step;
        $max = $min + 15000 + (($index % 2) * 5000);

        return [$min, $max];
    }

    private function buildDescription(string $title, string $roleName, string $companyName): string
    {
        return "{$companyName} เปิดรับสมัครตำแหน่ง {$title} (กลุ่มตำแหน่ง {$roleName}) "
            .'เพื่อร่วมพัฒนาและขับเคลื่อนงานกับทีมมืออาชีพ มีโอกาสเรียนรู้เทคโนโลยีและกระบวนการทำงานมาตรฐานองค์กร '
            .'พร้อมสวัสดิการและแผนการเติบโตในสายอาชีพอย่างต่อเนื่อง';
    }

    /**
     * @param  Collection<string, Skill>  $skills
     * @param  array<string, array{probability: int, levels: array<int, int>, required_prob: int}>  $skillSpecs
     * @return array<int, array{required_level: int, is_required: bool}>
     */
    private function buildSkillPivotData($skills, array $skillSpecs, bool $isInternship, int $postingIndex): array
    {
        $pivotData = [];

        foreach ($skillSpecs as $slug => $spec) {
            $skill = $skills->get($slug);

            if (! $skill) {
                continue;
            }

            if (mt_rand(1, 100) > $spec['probability']) {
                continue;
            }

            $level = $this->pickWeightedLevel($spec['levels']);
            if ($isInternship && $level > 2) {
                $level = max(1, $level - 1);
            }

            $pivotData[$skill->id] = [
                'required_level' => $level,
                'is_required' => mt_rand(1, 100) <= $spec['required_prob'],
            ];
        }

        // Guarantee at least 2 skills per posting so every posting contributes meaningful skill data.
        if (count($pivotData) < 2) {
            $fallbackSlugs = array_keys($skillSpecs);
            foreach ($fallbackSlugs as $offset => $slug) {
                if (count($pivotData) >= 2) {
                    break;
                }
                $skill = $skills->get($slug);
                if ($skill && ! isset($pivotData[$skill->id])) {
                    $pivotData[$skill->id] = [
                        'required_level' => $isInternship ? 2 : 3,
                        'is_required' => ($postingIndex + $offset) % 2 === 0,
                    ];
                }
            }
        }

        return $pivotData;
    }

    /**
     * @param  array<int, int>  $weights
     */
    private function pickWeightedLevel(array $weights): int
    {
        $total = array_sum($weights);
        $roll = mt_rand(1, max(1, $total));
        $cumulative = 0;

        foreach ($weights as $level => $weight) {
            $cumulative += $weight;
            if ($roll <= $cumulative) {
                return (int) $level;
            }
        }

        return 3;
    }

    /**
     * @return array<string, array{
     *     companies: list<string>,
     *     locations: list<string>,
     *     work_modes: list<WorkMode>,
     *     salary_base: int,
     *     titles: list<string>,
     *     skills: array<string, array{probability: int, levels: array<int, int>, required_prob: int}>
     * }>
     */
    private function roleConfigurations(): array
    {
        return [
            'backend-developer' => [
                'companies' => ['techcorp-thailand', 'siam-fintech-solutions', 'nextgen-commerce', 'lanna-cloud-studio'],
                'locations' => ['กรุงเทพมหานคร', 'นนทบุรี', 'เชียงใหม่'],
                'work_modes' => [WorkMode::Hybrid, WorkMode::Remote, WorkMode::Onsite],
                'salary_base' => 28000,
                'titles' => [
                    'Backend Developer (Laravel / MySQL)',
                    'Junior Backend Developer',
                    'Backend Engineer (API & Payment)',
                    'PHP / Laravel Backend Developer',
                    'Senior Backend Developer (Microservices)',
                    'นักศึกษาฝึกงาน Backend Developer',
                    'Backend Developer (E-Commerce Platform)',
                    'API & Database Developer',
                    'Backend Software Engineer (Fintech)',
                    'Junior PHP Developer',
                    'Backend Developer (Cloud & Docker)',
                    'Software Engineer - Backend Systems',
                    'Backend Developer (Order & Inventory)',
                    'นักพัฒนาซอฟต์แวร์ฝั่งหลังบ้าน (Backend)',
                ],
                'skills' => [
                    'sql-relational-database' => ['probability' => 92, 'levels' => [2 => 20, 3 => 55, 4 => 20, 5 => 5], 'required_prob' => 95],
                    'rest-api-design' => ['probability' => 88, 'levels' => [2 => 20, 3 => 50, 4 => 25, 5 => 5], 'required_prob' => 90],
                    'php-laravel' => ['probability' => 75, 'levels' => [2 => 25, 3 => 50, 4 => 20, 5 => 5], 'required_prob' => 85],
                    'git-version-control' => ['probability' => 78, 'levels' => [2 => 30, 3 => 60, 4 => 10], 'required_prob' => 85],
                    'docker-containerization' => ['probability' => 52, 'levels' => [1 => 15, 2 => 45, 3 => 35, 4 => 5], 'required_prob' => 50],
                    'automated-testing' => ['probability' => 45, 'levels' => [2 => 40, 3 => 45, 4 => 15], 'required_prob' => 55],
                    'agile-scrum-collaboration' => ['probability' => 40, 'levels' => [2 => 40, 3 => 50, 4 => 10], 'required_prob' => 45],
                ],
            ],
            'frontend-developer' => [
                'companies' => ['techcorp-thailand', 'nextgen-commerce', 'digital-spark-agency', 'lanna-cloud-studio'],
                'locations' => ['กรุงเทพมหานคร', 'เชียงใหม่', 'ปทุมธานี'],
                'work_modes' => [WorkMode::Hybrid, WorkMode::Remote],
                'salary_base' => 26000,
                'titles' => [
                    'Frontend Developer (JavaScript / Tailwind)',
                    'Junior Frontend Developer',
                    'Web UI Developer (HTML/CSS/JS)',
                    'Frontend Engineer (TypeScript)',
                    'นักศึกษาฝึกงาน Frontend Developer',
                    'Frontend Developer (E-Commerce Web)',
                    'Interactive Web Developer',
                    'Senior Frontend Developer',
                ],
                'skills' => [
                    'javascript-typescript' => ['probability' => 95, 'levels' => [2 => 20, 3 => 55, 4 => 20, 5 => 5], 'required_prob' => 95],
                    'html-css-tailwind' => ['probability' => 90, 'levels' => [2 => 15, 3 => 55, 4 => 25, 5 => 5], 'required_prob' => 95],
                    'git-version-control' => ['probability' => 75, 'levels' => [2 => 35, 3 => 55, 4 => 10], 'required_prob' => 80],
                    'rest-api-design' => ['probability' => 55, 'levels' => [1 => 20, 2 => 50, 3 => 30], 'required_prob' => 65],
                    'ui-ux-prototyping' => ['probability' => 45, 'levels' => [1 => 20, 2 => 55, 3 => 25], 'required_prob' => 40],
                    'automated-testing' => ['probability' => 30, 'levels' => [1 => 25, 2 => 50, 3 => 25], 'required_prob' => 35],
                ],
            ],
            'fullstack-developer' => [
                'companies' => ['techcorp-thailand', 'siam-fintech-solutions', 'lanna-cloud-studio'],
                'locations' => ['กรุงเทพมหานคร', 'เชียงใหม่'],
                'work_modes' => [WorkMode::Hybrid, WorkMode::Remote],
                'salary_base' => 32000,
                'titles' => [
                    'Full-Stack Web Developer (Laravel + JS)',
                    'Full-Stack Software Engineer',
                    'Junior Full-Stack Developer',
                    'Full-Stack Developer (SaaS Product)',
                    'Web Application Developer (Full-Stack)',
                    'Senior Full-Stack Developer',
                    'Full-Stack Developer (Cloud & API)',
                ],
                'skills' => [
                    'javascript-typescript' => ['probability' => 90, 'levels' => [2 => 20, 3 => 55, 4 => 25], 'required_prob' => 90],
                    'sql-relational-database' => ['probability' => 86, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 90],
                    'rest-api-design' => ['probability' => 85, 'levels' => [2 => 20, 3 => 55, 4 => 25], 'required_prob' => 85],
                    'php-laravel' => ['probability' => 70, 'levels' => [2 => 25, 3 => 50, 4 => 25], 'required_prob' => 80],
                    'html-css-tailwind' => ['probability' => 72, 'levels' => [2 => 30, 3 => 55, 4 => 15], 'required_prob' => 75],
                    'git-version-control' => ['probability' => 80, 'levels' => [2 => 25, 3 => 65, 4 => 10], 'required_prob' => 85],
                    'docker-containerization' => ['probability' => 48, 'levels' => [2 => 45, 3 => 45, 4 => 10], 'required_prob' => 45],
                ],
            ],
            'data-analyst' => [
                'companies' => ['siam-fintech-solutions', 'nextgen-commerce', 'techcorp-thailand', 'digital-spark-agency'],
                'locations' => ['กรุงเทพมหานคร', 'นนทบุรี'],
                'work_modes' => [WorkMode::Hybrid, WorkMode::Onsite],
                'salary_base' => 27000,
                'titles' => [
                    'Data Analyst (SQL & BI)',
                    'Junior Business Data Analyst',
                    'Financial Data Analyst',
                    'Marketing Data Analyst',
                    'นักศึกษาฝึกงาน Data Analyst',
                    'E-Commerce Data & Pricing Analyst',
                    'Product Data Analyst',
                    'Senior Data Analyst',
                    'Risk & Fraud Data Analyst',
                    'Data Visualization Specialist',
                ],
                'skills' => [
                    'sql-relational-database' => ['probability' => 92, 'levels' => [2 => 20, 3 => 50, 4 => 25, 5 => 5], 'required_prob' => 95],
                    'data-visualization-bi' => ['probability' => 85, 'levels' => [2 => 20, 3 => 55, 4 => 25], 'required_prob' => 90],
                    'excel-spreadsheet-modeling' => ['probability' => 80, 'levels' => [2 => 15, 3 => 55, 4 => 30], 'required_prob' => 85],
                    'python-data-analysis' => ['probability' => 68, 'levels' => [1 => 15, 2 => 35, 3 => 40, 4 => 10], 'required_prob' => 65],
                    'technical-communication' => ['probability' => 60, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 70],
                    'problem-solving-critical-thinking' => ['probability' => 55, 'levels' => [2 => 20, 3 => 60, 4 => 20], 'required_prob' => 65],
                ],
            ],
            'qa-engineer' => [
                'companies' => ['techcorp-thailand', 'siam-fintech-solutions', 'nextgen-commerce'],
                'locations' => ['กรุงเทพมหานคร', 'ปทุมธานี'],
                'work_modes' => [WorkMode::Hybrid, WorkMode::Onsite],
                'salary_base' => 25000,
                'titles' => [
                    'QA Engineer (Manual & Automated)',
                    'Junior Software Tester',
                    'Quality Assurance Specialist (API & Web)',
                    'Automated Test Engineer',
                    'นักศึกษาฝึกงาน Software QA',
                    'Senior QA Analyst',
                ],
                'skills' => [
                    'automated-testing' => ['probability' => 90, 'levels' => [2 => 25, 3 => 50, 4 => 25], 'required_prob' => 90],
                    'sql-relational-database' => ['probability' => 68, 'levels' => [1 => 20, 2 => 50, 3 => 30], 'required_prob' => 70],
                    'rest-api-design' => ['probability' => 60, 'levels' => [1 => 20, 2 => 55, 3 => 25], 'required_prob' => 65],
                    'git-version-control' => ['probability' => 55, 'levels' => [1 => 30, 2 => 55, 3 => 15], 'required_prob' => 60],
                    'agile-scrum-collaboration' => ['probability' => 65, 'levels' => [2 => 35, 3 => 55, 4 => 10], 'required_prob' => 75],
                    'problem-solving-critical-thinking' => ['probability' => 70, 'levels' => [2 => 30, 3 => 55, 4 => 15], 'required_prob' => 80],
                ],
            ],
            'ux-ui-designer' => [
                'companies' => ['digital-spark-agency', 'techcorp-thailand', 'nextgen-commerce', 'lanna-cloud-studio'],
                'locations' => ['กรุงเทพมหานคร', 'เชียงใหม่'],
                'work_modes' => [WorkMode::Hybrid, WorkMode::Remote],
                'salary_base' => 26000,
                'titles' => [
                    'UX/UI Designer (Web & Mobile)',
                    'Junior UI Designer',
                    'Product Designer (Figma / Design System)',
                    'นักศึกษาฝึกงาน UX/UI Designer',
                    'UX Researcher & Designer',
                    'Senior UX/UI Designer',
                ],
                'skills' => [
                    'ui-ux-prototyping' => ['probability' => 98, 'levels' => [2 => 15, 3 => 50, 4 => 30, 5 => 5], 'required_prob' => 98],
                    'html-css-tailwind' => ['probability' => 50, 'levels' => [1 => 40, 2 => 45, 3 => 15], 'required_prob' => 35],
                    'technical-communication' => ['probability' => 72, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 75],
                    'agile-scrum-collaboration' => ['probability' => 55, 'levels' => [2 => 40, 3 => 50, 4 => 10], 'required_prob' => 55],
                    'problem-solving-critical-thinking' => ['probability' => 65, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 70],
                ],
            ],
            'financial-accountant' => [
                'companies' => ['krungthep-audit-advisory', 'siam-fintech-solutions', 'nextgen-commerce', 'eastern-precision-mfg'],
                'locations' => ['กรุงเทพมหานคร', 'ชลบุรี', 'นนทบุรี'],
                'work_modes' => [WorkMode::Onsite, WorkMode::Hybrid],
                'salary_base' => 24000,
                'titles' => [
                    'นักบัญชีการเงิน (Financial Accountant)',
                    'เจ้าหน้าที่บัญชีอาวุโส (ปิดงบการเงิน)',
                    'ผู้ช่วยผู้ตรวจสอบบัญชี (Audit Assistant)',
                    'นักบัญชีภาษีอากรและปิดงบ',
                    'นักศึกษาฝึกงานฝ่ายบัญชีและการเงิน',
                    'เจ้าหน้าที่บัญชีลูกหนี้-เจ้าหนี้ (AP/AR)',
                    'นักบัญชีต้นทุนและสินค้าคงคลัง',
                    'หัวหน้าแผนกบัญชี (Accounting Supervisor)',
                ],
                'skills' => [
                    'financial-reporting' => ['probability' => 95, 'levels' => [2 => 20, 3 => 50, 4 => 25, 5 => 5], 'required_prob' => 95],
                    'tax-compliance' => ['probability' => 88, 'levels' => [2 => 20, 3 => 55, 4 => 25], 'required_prob' => 90],
                    'erp-accounting-software' => ['probability' => 80, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 85],
                    'excel-spreadsheet-modeling' => ['probability' => 85, 'levels' => [2 => 20, 3 => 55, 4 => 25], 'required_prob' => 90],
                    'technical-communication' => ['probability' => 45, 'levels' => [2 => 40, 3 => 50, 4 => 10], 'required_prob' => 50],
                ],
            ],
            'digital-marketing-specialist' => [
                'companies' => ['digital-spark-agency', 'nextgen-commerce', 'lanna-cloud-studio'],
                'locations' => ['กรุงเทพมหานคร', 'เชียงใหม่'],
                'work_modes' => [WorkMode::Hybrid, WorkMode::Onsite],
                'salary_base' => 23000,
                'titles' => [
                    'นักการตลาดดิจิทัล (Performance Marketing)',
                    'SEO & Content Marketing Specialist',
                    'Digital Campaign Executive',
                    'นักศึกษาฝึกงาน Digital Marketing',
                    'E-Commerce Growth Marketer',
                    'Senior Digital Marketing Strategist',
                ],
                'skills' => [
                    'digital-marketing-analytics' => ['probability' => 95, 'levels' => [2 => 20, 3 => 55, 4 => 25], 'required_prob' => 95],
                    'seo-sem-content' => ['probability' => 85, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 85],
                    'excel-spreadsheet-modeling' => ['probability' => 60, 'levels' => [1 => 20, 2 => 50, 3 => 30], 'required_prob' => 60],
                    'data-visualization-bi' => ['probability' => 40, 'levels' => [1 => 30, 2 => 50, 3 => 20], 'required_prob' => 40],
                    'technical-communication' => ['probability' => 70, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 75],
                ],
            ],
            'hr-coordinator' => [
                'companies' => ['krungthep-audit-advisory', 'eastern-precision-mfg', 'techcorp-thailand'],
                'locations' => ['กรุงเทพมหานคร', 'ชลบุรี'],
                'work_modes' => [WorkMode::Onsite, WorkMode::Hybrid],
                'salary_base' => 22000,
                'titles' => [
                    'เจ้าหน้าที่สรรหาบุคลากร (HR Recruitment)',
                    'เจ้าหน้าที่ทรัพยากรบุคคล (HR Generalist)',
                    'ผู้ประสานงานฝ่ายบุคคลและแรงงานสัมพันธ์',
                    'นักศึกษาฝึกงานฝ่ายทรัพยากรบุคคล',
                    'Talent Acquisition Specialist',
                ],
                'skills' => [
                    'hr-recruitment-labor-law' => ['probability' => 95, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 95],
                    'excel-spreadsheet-modeling' => ['probability' => 75, 'levels' => [2 => 35, 3 => 55, 4 => 10], 'required_prob' => 80],
                    'technical-communication' => ['probability' => 80, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 85],
                    'problem-solving-critical-thinking' => ['probability' => 55, 'levels' => [2 => 35, 3 => 55, 4 => 10], 'required_prob' => 60],
                ],
            ],
            'industrial-engineer' => [
                'companies' => ['eastern-precision-mfg', 'nextgen-commerce'],
                'locations' => ['ชลบุรี', 'ระยอง', 'สมุทรปราการ'],
                'work_modes' => [WorkMode::Onsite],
                'salary_base' => 26000,
                'titles' => [
                    'วิศวกรอุตสาหการ (Production Planning)',
                    'วิศวกรปรับปรุงกระบวนการผลิต (IE / Lean)',
                    'Process Improvement Engineer',
                    'นักศึกษาฝึกงานวิศวกรรมอุตสาหการ',
                    'วิศวกรวางแผนและควบคุมการผลิต',
                    'Senior Industrial Engineer',
                    'Supply Chain & Warehouse IE Engineer',
                ],
                'skills' => [
                    'lean-six-sigma' => ['probability' => 92, 'levels' => [2 => 20, 3 => 55, 4 => 25], 'required_prob' => 95],
                    'excel-spreadsheet-modeling' => ['probability' => 82, 'levels' => [2 => 20, 3 => 55, 4 => 25], 'required_prob' => 85],
                    'iso-quality-management' => ['probability' => 65, 'levels' => [2 => 35, 3 => 50, 4 => 15], 'required_prob' => 70],
                    'cad-engineering-drawing' => ['probability' => 50, 'levels' => [1 => 25, 2 => 50, 3 => 25], 'required_prob' => 45],
                    'problem-solving-critical-thinking' => ['probability' => 70, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 75],
                ],
            ],
            'quality-control-engineer' => [
                'companies' => ['eastern-precision-mfg'],
                'locations' => ['ชลบุรี', 'ระยอง'],
                'work_modes' => [WorkMode::Onsite],
                'salary_base' => 25000,
                'titles' => [
                    'วิศวกรควบคุมคุณภาพ (QC Engineer)',
                    'วิศวกรประกันคุณภาพ (QA / ISO)',
                    'Quality Assurance Engineer (Automotive Parts)',
                    'นักศึกษาฝึกงานวิศวกรคุณภาพ',
                    'Supplier Quality Engineer (SQE)',
                ],
                'skills' => [
                    'iso-quality-management' => ['probability' => 96, 'levels' => [2 => 15, 3 => 55, 4 => 30], 'required_prob' => 95],
                    'lean-six-sigma' => ['probability' => 70, 'levels' => [2 => 30, 3 => 55, 4 => 15], 'required_prob' => 70],
                    'excel-spreadsheet-modeling' => ['probability' => 65, 'levels' => [2 => 35, 3 => 55, 4 => 10], 'required_prob' => 70],
                    'problem-solving-critical-thinking' => ['probability' => 80, 'levels' => [2 => 20, 3 => 60, 4 => 20], 'required_prob' => 85],
                ],
            ],
            'automation-engineer' => [
                'companies' => ['eastern-precision-mfg', 'techcorp-thailand'],
                'locations' => ['ชลบุรี', 'ระยอง', 'ปทุมธานี'],
                'work_modes' => [WorkMode::Onsite],
                'salary_base' => 28000,
                'titles' => [
                    'วิศวกรระบบอัตโนมัติ (PLC / SCADA)',
                    'Automation & Robotics Engineer',
                    'Junior Control Systems Engineer',
                    'นักศึกษาฝึกงานวิศวกรรมระบบอัตโนมัติ',
                    'Senior Factory Automation Engineer',
                ],
                'skills' => [
                    'plc-automation-systems' => ['probability' => 96, 'levels' => [2 => 20, 3 => 50, 4 => 25, 5 => 5], 'required_prob' => 95],
                    'cad-engineering-drawing' => ['probability' => 75, 'levels' => [2 => 30, 3 => 55, 4 => 15], 'required_prob' => 75],
                    'iso-quality-management' => ['probability' => 45, 'levels' => [1 => 30, 2 => 55, 3 => 15], 'required_prob' => 45],
                    'problem-solving-critical-thinking' => ['probability' => 70, 'levels' => [2 => 25, 3 => 55, 4 => 20], 'required_prob' => 75],
                ],
            ],
        ];
    }
}
