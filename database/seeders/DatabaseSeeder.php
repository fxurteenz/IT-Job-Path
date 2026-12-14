<?php

namespace Database\Seeders;

use App\Enums\ApprovalStatus;
use App\Enums\SkillLevel;
use App\Enums\UserRole;
use App\Models\Company;
use App\Models\JobRole;
use App\Models\JobRoleCategory;
use App\Models\Skill;
use App\Models\SkillCategory;
use App\Models\SkillLevelDescription;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database with baseline Phase 1 master data.
     */
    public function run(): void
    {
        $admin = User::query()->updateOrCreate(
            ['email' => 'admin@itjobpath.local'],
            [
                'name' => 'ผู้ดูแลระบบกลาง',
                'password' => Hash::make('password'),
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $company = Company::query()->updateOrCreate(
            ['slug' => 'techcorp-thailand'],
            [
                'name' => 'บริษัท เทคคอร์ป (ประเทศไทย) จำกัด',
                'tax_id' => '0105560000123',
                'description' => 'บริษัทพัฒนาซอฟต์แวร์และโซลูชันดิจิทัลสำหรับองค์กร',
                'website' => 'https://techcorp.example.com',
                'contact_phone' => '02-000-1234',
                'status' => ApprovalStatus::Approved,
                'reviewed_by' => $admin->id,
                'reviewed_at' => now(),
            ],
        );

        User::query()->updateOrCreate(
            ['email' => 'hr@techcorp.local'],
            [
                'name' => 'ฝ่ายทรัพยากรบุคคล เทคคอร์ป',
                'password' => Hash::make('password'),
                'role' => UserRole::Employer,
                'company_id' => $company->id,
                'email_verified_at' => now(),
                'is_active' => true,
            ],
        );

        $this->seedJobRoles($admin);
        $this->seedSkills($admin);
    }

    private function seedJobRoles(User $admin): void
    {
        $categories = [
            [
                'slug' => 'it-digital',
                'name' => 'เทคโนโลยีสารสนเทศและดิจิทัล',
                'sort_order' => 1,
                'roles' => [
                    [
                        'slug' => 'backend-developer',
                        'name' => 'Backend Developer',
                        'description' => 'ออกแบบและพัฒนาระบบหลังบ้าน ฐานข้อมูล และ API สำหรับเว็บและแอปพลิเคชัน',
                    ],
                    [
                        'slug' => 'data-analyst',
                        'name' => 'Data Analyst',
                        'description' => 'วิเคราะห์ข้อมูลเชิงธุรกิจ สร้างรายงาน และสรุป Insight เพื่อสนับสนุนการตัดสินใจ',
                    ],
                ],
            ],
            [
                'slug' => 'business-accounting',
                'name' => 'บริหารธุรกิจ การเงิน และการบัญชี',
                'sort_order' => 2,
                'roles' => [
                    [
                        'slug' => 'financial-accountant',
                        'name' => 'นักบัญชีการเงิน (Financial Accountant)',
                        'description' => 'จัดทำบัญชี ปิดงบการเงิน และตรวจสอบความถูกต้องตามมาตรฐานการรายงานทางการเงิน',
                    ],
                ],
            ],
            [
                'slug' => 'engineering-manufacturing',
                'name' => 'วิศวกรรมและการผลิต',
                'sort_order' => 3,
                'roles' => [
                    [
                        'slug' => 'industrial-engineer',
                        'name' => 'วิศวกรอุตสาหการ (Industrial Engineer)',
                        'description' => 'วางแผนและปรับปรุงกระบวนการผลิต การควบคุมคุณภาพ และการลดต้นทุนในสายการผลิต',
                    ],
                ],
            ],
        ];

        foreach ($categories as $categoryData) {
            $category = JobRoleCategory::query()->updateOrCreate(
                ['slug' => $categoryData['slug']],
                [
                    'name' => $categoryData['name'],
                    'sort_order' => $categoryData['sort_order'],
                ],
            );

            foreach ($categoryData['roles'] as $roleData) {
                JobRole::query()->updateOrCreate(
                    ['slug' => $roleData['slug']],
                    [
                        'job_role_category_id' => $category->id,
                        'name' => $roleData['name'],
                        'description' => $roleData['description'],
                        'status' => ApprovalStatus::Approved,
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => now(),
                    ],
                );
            }
        }
    }

    private function seedSkills(User $admin): void
    {
        $categories = [
            [
                'slug' => 'software-development',
                'name' => 'การพัฒนาซอฟต์แวร์และระบบ',
                'sort_order' => 1,
                'skills' => [
                    [
                        'slug' => 'rest-api-design',
                        'name' => 'การออกแบบและพัฒนา RESTful API',
                        'description' => 'การออกแบบ Endpoint, HTTP Status, การยืนยันตัวตน และโครงสร้าง JSON',
                        'levels' => [
                            1 => 'เข้าใจแนวคิด HTTP Methods, Status Codes และรูปแบบข้อมูล JSON พื้นฐาน',
                            2 => 'สร้าง CRUD Endpoint พื้นฐานตามโครงสร้างที่กำหนดได้',
                            3 => 'ออกแบบ REST API ที่มี Validation, Authentication, Pagination และจัดการ Error ได้ครบถ้วน',
                            4 => 'ออกแบบ API ขนาดใหญ่ รองรับ Versioning, Rate Limiting, Security และปรับจูนประสิทธิภาพได้',
                            5 => 'กำหนดมาตรฐานสถาปัตยกรรม API ระดับองค์กร และวางระบบเชื่อมต่อข้ามบริการซับซ้อนได้',
                        ],
                    ],
                    [
                        'slug' => 'sql-relational-database',
                        'name' => 'SQL และฐานข้อมูลเชิงสัมพันธ์',
                        'description' => 'การออกแบบ Schema, การเขียนคำสั่ง SQL และการเพิ่มประสิทธิภาพการสืบค้นข้อมูล',
                        'levels' => [
                            1 => 'เข้าใจตาราง Primary/Foreign Key และเขียนคำสั่ง SELECT เบื้องต้นได้',
                            2 => 'เขียน JOIN, GROUP BY และสร้างตารางตามหลัก Normalization พื้นฐานได้',
                            3 => 'ออกแบบ Schema สำหรับระบบงานจริง ใช้ Transaction และวาง Index ได้อย่างเหมาะสม',
                            4 => 'วิเคราะห์ Execution Plan แก้ปัญหา Slow Query และออกแบบรายงานสถิติซับซ้อนได้',
                            5 => 'วางสถาปัตยกรรมฐานข้อมูลความพร้อมใช้งานสูง การสำรองกู้คืน และการจัดการข้อมูลขนาดใหญ่ได้',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'accounting-finance',
                'name' => 'การบัญชีและการเงิน',
                'sort_order' => 2,
                'skills' => [
                    [
                        'slug' => 'financial-reporting',
                        'name' => 'การจัดทำงบการเงินตามมาตรฐานบัญชี',
                        'description' => 'การบันทึกบัญชี ปรับปรุงรายการ และจัดทำงบการเงินตามมาตรฐาน TFRS',
                        'levels' => [
                            1 => 'เข้าใจสมการบัญชี หมวดบัญชี และโครงสร้างงบการเงินพื้นฐาน',
                            2 => 'บันทึกรายการค้าประจำวันและกระทบยอดบัญชีเบื้องต้นได้',
                            3 => 'ปรับปรุงรายการปิดบัญชีและจัดทำงบฐานะการเงิน/งบกำไรขาดทุนได้ด้วยตนเอง',
                            4 => 'วิเคราะห์ความถูกต้องตามมาตรฐาน TFRS และจัดการรายการซับซ้อนหรือภาษีอากรที่เกี่ยวข้องได้',
                            5 => 'วางระบบบัญชีและควบคุมภายในระดับองค์กร รวมถึงให้คำปรึกษาเชิงกลยุทธ์ด้านรายงานทางการเงินได้',
                        ],
                    ],
                ],
            ],
        ];

        foreach ($categories as $categoryData) {
            $category = SkillCategory::query()->updateOrCreate(
                ['slug' => $categoryData['slug']],
                [
                    'name' => $categoryData['name'],
                    'sort_order' => $categoryData['sort_order'],
                ],
            );

            foreach ($categoryData['skills'] as $skillData) {
                $skill = Skill::query()->updateOrCreate(
                    ['slug' => $skillData['slug']],
                    [
                        'skill_category_id' => $category->id,
                        'name' => $skillData['name'],
                        'description' => $skillData['description'],
                        'status' => ApprovalStatus::Approved,
                        'reviewed_by' => $admin->id,
                        'reviewed_at' => now(),
                    ],
                );

                foreach (SkillLevel::cases() as $level) {
                    SkillLevelDescription::query()->updateOrCreate(
                        [
                            'skill_id' => $skill->id,
                            'level' => $level->value,
                        ],
                        [
                            'description' => $skillData['levels'][$level->value],
                        ],
                    );
                }
            }
        }
    }
}
