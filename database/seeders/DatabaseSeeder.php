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

        $this->seedCompaniesAndEmployers($admin);
        $this->seedJobRoles($admin);
        $this->seedSkills($admin);
        $this->seedKeywordsAndUnmappedTerms($admin);

        $this->call(JobPostingSeeder::class);
    }

    private function seedCompaniesAndEmployers(User $admin): void
    {
        $companies = [
            [
                'slug' => 'techcorp-thailand',
                'name' => 'บริษัท เทคคอร์ป (ประเทศไทย) จำกัด',
                'tax_id' => '0105560000123',
                'description' => 'บริษัทพัฒนาซอฟต์แวร์และโซลูชันดิจิทัลสำหรับองค์กร',
                'website' => 'https://techcorp.example.com',
                'contact_phone' => '02-000-1234',
                'status' => ApprovalStatus::Approved,
                'employer_email' => 'hr@techcorp.local',
                'employer_name' => 'ฝ่ายทรัพยากรบุคคล เทคคอร์ป',
            ],
            [
                'slug' => 'siam-fintech-solutions',
                'name' => 'บริษัท สยาม ฟินเทค โซลูชันส์ จำกัด',
                'tax_id' => '0105562000456',
                'description' => 'ผู้พัฒนาแพลตฟอร์มการเงินดิจิทัล ระบบชำระเงิน และการวิเคราะห์ข้อมูลความเสี่ยง',
                'website' => 'https://siamfintech.example.com',
                'contact_phone' => '02-111-2345',
                'status' => ApprovalStatus::Approved,
                'employer_email' => 'talent@siamfintech.local',
                'employer_name' => 'ทีมสรรหาบุคลากร สยามฟินเทค',
            ],
            [
                'slug' => 'nextgen-commerce',
                'name' => 'บริษัท เน็กซ์เจน คอมเมิร์ซ จำกัด (มหาชน)',
                'tax_id' => '0107561000789',
                'description' => 'แพลตฟอร์มอีคอมเมิร์ซและระบบโลจิสติกส์อัจฉริยะระดับประเทศ',
                'website' => 'https://nextgencommerce.example.com',
                'contact_phone' => '02-222-3456',
                'status' => ApprovalStatus::Approved,
                'employer_email' => 'careers@nextgencommerce.local',
                'employer_name' => 'ฝ่ายบุคคล เน็กซ์เจน คอมเมิร์ซ',
            ],
            [
                'slug' => 'krungthep-audit-advisory',
                'name' => 'บริษัท กรุงเทพ ออดิท แอนด์ แอดไวซอรี่ จำกัด',
                'tax_id' => '0105558000321',
                'description' => 'สำนักงานตรวจสอบบัญชี ที่ปรึกษาภาษีอากร และวางระบบบัญชีครบวงจร',
                'website' => 'https://bkk-audit.example.com',
                'contact_phone' => '02-333-4567',
                'status' => ApprovalStatus::Approved,
                'employer_email' => 'hr@bkk-audit.local',
                'employer_name' => 'ฝ่ายทรัพยากรบุคคล กรุงเทพออดิท',
            ],
            [
                'slug' => 'eastern-precision-mfg',
                'name' => 'บริษัท อีสเทิร์น พรีซิชั่น แมนูแฟคเจอริ่ง จำกัด',
                'tax_id' => '0205559000654',
                'description' => 'ผู้ผลิตชิ้นส่วนยานยนต์และอุปกรณ์อัตโนมัติในนิคมอุตสาหกรรมภาคตะวันออก',
                'website' => 'https://easternprecision.example.com',
                'contact_phone' => '038-444-5678',
                'status' => ApprovalStatus::Approved,
                'employer_email' => 'recruit@easternprecision.local',
                'employer_name' => 'ฝ่ายบุคคล อีสเทิร์น พรีซิชั่น',
            ],
            [
                'slug' => 'digital-spark-agency',
                'name' => 'บริษัท ดิจิทัล สปาร์ค เอเจนซี่ จำกัด',
                'tax_id' => '0105563000987',
                'description' => 'เอเจนซี่การตลาดดิจิทัล ออกแบบประสบการณ์ผู้ใช้ และผลิตคอนเทนต์เชิงกลยุทธ์',
                'website' => 'https://digitalspark.example.com',
                'contact_phone' => '02-555-6789',
                'status' => ApprovalStatus::Approved,
                'employer_email' => 'jobs@digitalspark.local',
                'employer_name' => 'ทีม People & Culture ดิจิทัล สปาร์ค',
            ],
            [
                'slug' => 'lanna-cloud-studio',
                'name' => 'บริษัท ล้านนา คลาวด์ สตูดิโอ จำกัด',
                'tax_id' => '0505564000112',
                'description' => 'สตูดิโอพัฒนาเว็บแอปพลิเคชันและระบบคลาวด์ในจังหวัดเชียงใหม่',
                'website' => 'https://lannacloud.example.com',
                'contact_phone' => '053-666-7890',
                'status' => ApprovalStatus::Approved,
                'employer_email' => 'hr@lannacloud.local',
                'employer_name' => 'ฝ่ายบุคคล ล้านนา คลาวด์',
            ],
            [
                'slug' => 'horizon-edtech-startup',
                'name' => 'บริษัท ฮอไรซอน สตาร์ทอัพ จำกัด',
                'tax_id' => '0105569000999',
                'description' => 'บริษัทเทคโนโลยีเกิดใหม่ด้าน EdTech และแพลตฟอร์มการเรียนรู้ออนไลน์',
                'website' => 'https://horizon-edtech.example.com',
                'contact_phone' => '02-777-8901',
                'status' => ApprovalStatus::Approved,
                'employer_email' => 'founder@horizon.local',
                'employer_name' => 'ผู้ประสานงาน ฮอไรซอน',
            ],
        ];

        Company::query()->where('slug', 'horizon-startup-pending')->delete();

        foreach ($companies as $data) {
            $isApproved = $data['status'] === ApprovalStatus::Approved;

            $company = Company::query()->updateOrCreate(
                ['slug' => $data['slug']],
                [
                    'name' => $data['name'],
                    'tax_id' => $data['tax_id'],
                    'description' => $data['description'],
                    'website' => $data['website'],
                    'contact_phone' => $data['contact_phone'],
                    'status' => $data['status'],
                    'reviewed_by' => $isApproved ? $admin->id : null,
                    'reviewed_at' => $isApproved ? now() : null,
                ],
            );

            User::query()->updateOrCreate(
                ['email' => $data['employer_email']],
                [
                    'name' => $data['employer_name'],
                    'password' => Hash::make('password'),
                    'role' => UserRole::Employer,
                    'company_id' => $company->id,
                    'email_verified_at' => now(),
                    'is_active' => true,
                ],
            );
        }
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
                        'slug' => 'frontend-developer',
                        'name' => 'Frontend Developer',
                        'description' => 'พัฒนาส่วนติดต่อผู้ใช้ (UI) บนเว็บแอปพลิเคชันให้ตอบสนองรวดเร็วและเข้าถึงได้ง่าย',
                    ],
                    [
                        'slug' => 'fullstack-developer',
                        'name' => 'Full-Stack Developer',
                        'description' => 'พัฒนาซอฟต์แวร์ทั้งส่วนหน้าบ้านและหลังบ้าน รวมถึงเชื่อมต่อฐานข้อมูลและระบบคลาวด์',
                    ],
                    [
                        'slug' => 'data-analyst',
                        'name' => 'Data Analyst',
                        'description' => 'วิเคราะห์ข้อมูลเชิงธุรกิจ สร้างรายงาน และสรุป Insight เพื่อสนับสนุนการตัดสินใจ',
                    ],
                    [
                        'slug' => 'qa-engineer',
                        'name' => 'QA / Software Tester',
                        'description' => 'ออกแบบแผนการทดสอบ ทดสอบระบบทั้งแบบ Manual และ Automated เพื่อประกันคุณภาพซอฟต์แวร์',
                    ],
                    [
                        'slug' => 'ux-ui-designer',
                        'name' => 'UX/UI Designer',
                        'description' => 'วิจัยประสบการณ์ผู้ใช้ ออกแบบ Wireframe, Prototype และระบบ Design System',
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
                    [
                        'slug' => 'digital-marketing-specialist',
                        'name' => 'นักการตลาดดิจิทัล (Digital Marketing Specialist)',
                        'description' => 'วางแผนแคมเปญโฆษณาออนไลน์ วิเคราะห์ผลลัพธ์ และเพิ่มการเติบโตทางธุรกิจ',
                    ],
                    [
                        'slug' => 'hr-coordinator',
                        'name' => 'เจ้าหน้าที่ทรัพยากรบุคคล (HR Coordinator)',
                        'description' => 'ดูแลการสรรหาว่าจ้าง ทะเบียนประวัติพนักงาน และประสานงานด้านแรงงานสัมพันธ์',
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
                    [
                        'slug' => 'quality-control-engineer',
                        'name' => 'วิศวกรควบคุมคุณภาพ (QC/QA Engineer)',
                        'description' => 'ตรวจสอบมาตรฐานผลิตภัณฑ์ วิเคราะห์สาเหตุของเสีย และดูแลระบบคุณภาพ ISO',
                    ],
                    [
                        'slug' => 'automation-engineer',
                        'name' => 'วิศวกรระบบอัตโนมัติ (Automation Engineer)',
                        'description' => 'ออกแบบและบำรุงรักษาระบบควบคุมอัตโนมัติ PLC และเครื่องจักรในโรงงาน',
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
                    [
                        'slug' => 'php-laravel',
                        'name' => 'PHP และ Laravel Framework',
                        'description' => 'การพัฒนาเว็บแอปพลิเคชันและ API ด้วยภาษา PHP สมัยใหม่และ Laravel',
                        'levels' => [
                            1 => 'เข้าใจไวยากรณ์ PHP พื้นฐาน โครงสร้าง MVC และ Routing ของ Laravel',
                            2 => 'สร้าง Controller, Model, Migration และ Eloquent Query พื้นฐานได้',
                            3 => 'พัฒนาฟีเจอร์ครบวงจรด้วย FormRequest, Policy, Resource, Action และเขียน Test ได้',
                            4 => 'ปรับจูนประสิทธิภาพ Eloquent ป้องกัน N+1 Query และออกแบบโครงสร้างโมดูลขนาดใหญ่ได้',
                            5 => 'วางสถาปัตยกรรมระบบ Laravel ระดับองค์กร ปรับแต่ง Core Package และดูแลความปลอดภัยเชิงลึกได้',
                        ],
                    ],
                    [
                        'slug' => 'javascript-typescript',
                        'name' => 'JavaScript และ TypeScript',
                        'description' => 'การเขียนโปรแกรมฝั่ง Client และ Server ด้วย ES6+ และ TypeScript',
                        'levels' => [
                            1 => 'เข้าใจตัวแปร ฟังก์ชัน Array/Object และ DOM Manipulation พื้นฐาน',
                            2 => 'เขียน Async/Await เรียกใช้งาน REST API และจัดการ State เบื้องต้นได้',
                            3 => 'พัฒนาคอมโพเนนต์ที่นำกลับมาใช้ใหม่ได้ด้วย TypeScript และจัดการ Error ได้รัดกุม',
                            4 => 'ออกแบบสถาปัตยกรรม Frontend State, Type System ขั้นสูง และปรับจูน Bundle Performance ได้',
                            5 => 'กำหนดมาตรฐาน Engineering, Tooling และพัฒนาไลบรารีหรือเฟรมเวิร์กภายในองค์กรได้',
                        ],
                    ],
                    [
                        'slug' => 'html-css-tailwind',
                        'name' => 'HTML, CSS และ Tailwind CSS',
                        'description' => 'การจัดวางเลย์เอาต์ Responsive Web Design และหลักการ Accessibility',
                        'levels' => [
                            1 => 'เข้าใจ Semantic HTML และสมบัติ CSS พื้นฐาน (Flexbox, Margin, Padding)',
                            2 => 'สร้างหน้าเว็บ Responsive ด้วย Grid/Flexbox และ Utility Classes ของ Tailwind ได้',
                            3 => 'สร้าง Design Tokens, Component UI ที่รองรับ Accessibility (WCAG) และทุกขนาดหน้าจอได้',
                            4 => 'ปรับแต่งแอนิเมชัน ประสิทธิภาพการเรนเดอร์ และวางระบบ Design System ของทีมได้',
                            5 => 'กำหนดมาตรฐาน UI Architecture, Accessibility ระดับสูง และ Cross-browser Compatibility ระดับองค์กรได้',
                        ],
                    ],
                    [
                        'slug' => 'git-version-control',
                        'name' => 'Git และการทำงานร่วมกันผ่าน Version Control',
                        'description' => 'การจัดการ Branch, Pull Request, Code Review และแก้ไข Conflict',
                        'levels' => [
                            1 => 'เข้าใจคำสั่งพื้นฐาน clone, add, commit, push และ pull',
                            2 => 'สร้าง Branch, เปิด Pull Request และแก้ไข Merge Conflict เบื้องต้นได้',
                            3 => 'ใช้งาน Git Workflow ของทีม (เช่น Git Flow / Trunk-based) และทำ Code Review ได้',
                            4 => 'ใช้ rebase, cherry-pick, bisect และวางมาตรฐาน CI Checks ร่วมกับ Git ได้',
                            5 => 'ออกแบบกลยุทธ์ Branching, Release Management และ Monorepo สำหรับองค์กรขนาดใหญ่ได้',
                        ],
                    ],
                    [
                        'slug' => 'docker-containerization',
                        'name' => 'Docker และ Containerization',
                        'description' => 'การสร้าง Container, Dockerfile, Docker Compose และการเตรียมสภาพแวดล้อมรันระบบ',
                        'levels' => [
                            1 => 'เข้าใจแนวคิด Container vs Virtual Machine และรันคำสั่ง docker เบื้องต้นได้',
                            2 => 'ใช้งาน Docker Compose เพื่อรันบริการพัฒนา (App, DB) ในเครื่องได้',
                            3 => 'เขียน Dockerfile แบบ Multi-stage Build และจัดการ Network/Volume สำหรับงานจริงได้',
                            4 => 'ปรับขนาด Image ลดช่องโหว่ความปลอดภัย และเชื่อมต่อ CI/CD Pipeline ได้',
                            5 => 'ออกแบบระบบ Container Orchestration (Kubernetes/ECS) และโครงสร้างพื้นฐานระดับ Production ได้',
                        ],
                    ],
                    [
                        'slug' => 'automated-testing',
                        'name' => 'การทดสอบซอฟต์แวร์อัตโนมัติ (Automated Testing)',
                        'description' => 'การเขียน Unit Test, Feature/Integration Test และ End-to-End Test',
                        'levels' => [
                            1 => 'เข้าใจความแตกต่างระหว่าง Unit, Integration และ E2E Test',
                            2 => 'เขียน Test Case พื้นฐานตรวจสอบ Happy Path และ Validation ได้',
                            3 => 'เขียน Test ครอบคลุม Edge Cases, Authorization, Database และรันใน CI ได้',
                            4 => 'ออกแบบ Test Strategy, Mocking/Stubbing และ E2E Pipeline ลด Defect ก่อน Release ได้',
                            5 => 'วางวัฒนธรรมและสถาปัตยกรรม Quality Engineering และ Test Automation ทั้งองค์กรได้',
                        ],
                    ],
                    [
                        'slug' => 'ui-ux-prototyping',
                        'name' => 'การออกแบบ UX/UI และ Prototype (Figma)',
                        'description' => 'การทำ User Research, Wireframe, Interactive Prototype และ Design System',
                        'levels' => [
                            1 => 'เข้าใจหลักการ Usability พื้นฐานและเครื่องมือออกแบบเบื้องต้น',
                            2 => 'สร้าง Wireframe และหน้าจอ Mockup ตาม Requirement ที่กำหนดได้',
                            3 => 'ออกแบบ User Flow, Interactive Prototype และ Component Library ใน Figma ได้',
                            4 => 'ทำ Usability Testing วิเคราะห์พฤติกรรมผู้ใช้ และสร้าง Design System เชื่อมต่อทีม Dev ได้',
                            5 => 'วางกลยุทธ์ Product Experience และมาตรฐานการออกแบบระดับองค์กรได้',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'data-analytics',
                'name' => 'ข้อมูลและการวิเคราะห์',
                'sort_order' => 2,
                'skills' => [
                    [
                        'slug' => 'python-data-analysis',
                        'name' => 'Python สำหรับการวิเคราะห์ข้อมูล',
                        'description' => 'การทำความสะอาดข้อมูล วิเคราะห์สถิติ และจัดการข้อมูลด้วย Pandas / NumPy',
                        'levels' => [
                            1 => 'เข้าใจโครงสร้างข้อมูล Python พื้นฐาน (List, Dict, Loop) และ Jupyter Notebook',
                            2 => 'อ่านไฟล์ CSV/Excel ด้วย Pandas และทำความสะอาดข้อมูลเบื้องต้นได้',
                            3 => 'วิเคราะห์ข้อมูลเชิงลึก สร้าง Feature, Pivot และสรุปผลทางสถิติได้ด้วยตนเอง',
                            4 => 'สร้าง Data Pipeline อัตโนมัติ และประยุกต์ใช้โมเดลพยากรณ์ (Scikit-learn) ได้',
                            5 => 'ออกแบบสถาปัตยกรรม Data Science และระบบวิเคราะห์ข้อมูลขนาดใหญ่ระดับ Production ได้',
                        ],
                    ],
                    [
                        'slug' => 'data-visualization-bi',
                        'name' => 'Data Visualization และเครื่องมือ BI (Power BI / Tableau)',
                        'description' => 'การออกแบบ Dashboard, KPI Tracking และการเล่าเรื่องด้วยข้อมูล',
                        'levels' => [
                            1 => 'เข้าใจการเลือกใช้ประเภทกราฟให้เหมาะกับข้อมูลแต่ละชนิด',
                            2 => 'สร้างกราฟและรายงานพื้นฐานใน Power BI หรือ Tableau จากแหล่งข้อมูลเดียวได้',
                            3 => 'สร้าง Interactive Dashboard เชื่อมหลายแหล่งข้อมูล และคำนวณ DAX/Measure ได้',
                            4 => 'ออกแบบ Data Model ใน BI ปรับปรุงความเร็วการโหลด และสื่อสาร Insight ต่อผู้บริหารได้',
                            5 => 'วางระบบ Enterprise BI Governance และ Self-Service Analytics ทั้งองค์กรได้',
                        ],
                    ],
                    [
                        'slug' => 'excel-spreadsheet-modeling',
                        'name' => 'Microsoft Excel ขั้นสูงและการวิเคราะห์ข้อมูล',
                        'description' => 'การใช้สูตรซับซ้อน PivotTable, Power Query และแบบจำลองทางการเงิน/ธุรกิจ',
                        'levels' => [
                            1 => 'ใช้งานตาราง การจัดรูปแบบ และสูตรคำนวณพื้นฐาน (SUM, AVERAGE, IF) ได้',
                            2 => 'ใช้ VLOOKUP/XLOOKUP, COUNTIFS และสร้าง PivotTable เบื้องต้นได้',
                            3 => 'ใช้ Power Query, Dynamic Array และสร้างรายงานสรุปอัตโนมัติสำหรับงานประจำได้',
                            4 => 'สร้างแบบจำลองวิเคราะห์ความอ่อนไหว (Sensitivity Analysis) และ Macro/VBA ได้',
                            5 => 'ออกแบบระบบแม่แบบรายงานอัตโนมัติระดับองค์กรและตรวจสอบความถูกต้องเชิงลึกได้',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'accounting-finance',
                'name' => 'การบัญชีและการเงิน',
                'sort_order' => 3,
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
                    [
                        'slug' => 'tax-compliance',
                        'name' => 'การคำนวณและยื่นภาษีอากร (VAT / WHT / CIT)',
                        'description' => 'การจัดทำรายงานภาษีซื้อ-ขาย ภาษีหัก ณ ที่จ่าย และภาษีเงินได้นิติบุคคล',
                        'levels' => [
                            1 => 'เข้าใจประเภทภาษีธุรกิจหลัก (VAT, ภ.ง.ด. 1/3/53, ภ.ง.ด. 50/51)',
                            2 => 'จัดทำรายงานภาษีซื้อ-ขาย และคำนวณภาษีหัก ณ ที่จ่ายเบื้องต้นได้',
                            3 => 'ตรวจสอบเอกสารใบกำกับภาษี ยื่นแบบ ภ.พ.30 / ภ.ง.ด. และกระทบยอดบัญชีภาษีได้',
                            4 => 'วางแผนภาษีที่ถูกต้องตามประมวลรัษฎากร และประสานงานชี้แจงกรมสรรพากรได้',
                            5 => 'ให้คำปรึกษาโครงสร้างภาษีองค์กร ธุรกรรมข้ามประเทศ และบริหารความเสี่ยงทางภาษีได้',
                        ],
                    ],
                    [
                        'slug' => 'erp-accounting-software',
                        'name' => 'โปรแกรมบัญชีและระบบ ERP (SAP / Express / Peak)',
                        'description' => 'การใช้งานระบบบันทึกบัญชี การจัดการเจ้าหนี้-ลูกหนี้ และสินค้าคงคลังบน ERP',
                        'levels' => [
                            1 => 'เข้าใจผังบัญชีและการทำงานร่วมกันของโมดูลบัญชี-คลังสินค้าในระบบ ERP',
                            2 => 'บันทึกใบแจ้งหนี้ ใบเสร็จรับเงิน และออกรายงานบัญชีพื้นฐานในโปรแกรมได้',
                            3 => 'จัดการกระบวนการ AP/AR, ทรัพย์สินถาวร และปิดงวดบัญชีประจำเดือนบน ERP ได้',
                            4 => 'ตั้งค่าผังบัญชี เชื่อมต่อข้อมูลระหว่างโมดูล และตรวจสอบความผิดปกติของระบบได้',
                            5 => 'เป็นผู้นำโครงการวางระบบ ERP (ERP Implementation) และออกแบบ Workflow บัญชีองค์กรได้',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'business-marketing',
                'name' => 'ธุรกิจและการตลาด',
                'sort_order' => 4,
                'skills' => [
                    [
                        'slug' => 'digital-marketing-analytics',
                        'name' => 'การวิเคราะห์แคมเปญการตลาดดิจิทัล (GA4 / Ads Manager)',
                        'description' => 'การวัดผล Conversion, ROAS, CAC และการปรับปรุงประสิทธิภาพโฆษณา',
                        'levels' => [
                            1 => 'เข้าใจคำศัพท์การตลาดดิจิทัลพื้นฐาน (CTR, CPC, CPM, Conversion)',
                            2 => 'ตั้งค่าแคมเปญพื้นฐานและดูรายงาน Google Analytics / Meta Ads ได้',
                            3 => 'วิเคราะห์ Funnel, ทำ A/B Testing และปรับงบประมาณโฆษณาเพื่อเพิ่ม ROAS ได้',
                            4 => 'วางกลยุทธ์ Performance Marketing ข้ามช่องทาง และสร้าง Attribution Model ได้',
                            5 => 'กำหนดกลยุทธ์การเติบโต (Growth Strategy) และบริหารงบประมาณการตลาดระดับองค์กรได้',
                        ],
                    ],
                    [
                        'slug' => 'seo-sem-content',
                        'name' => 'SEO / SEM และการตลาดเชิงเนื้อหา',
                        'description' => 'การวิจัยคำค้นหา การปรับแต่งเว็บไซต์ On-page/Off-page และการวางแผนคอนเทนต์',
                        'levels' => [
                            1 => 'เข้าใจหลักการทำงานของ Search Engine และโครงสร้างคอนเทนต์ออนไลน์',
                            2 => 'วิจัย Keyword พื้นฐานและเขียนคอนเทนต์ตามแนวทาง SEO On-page ได้',
                            3 => 'วางแผน Content Calendar, ปรับแต่ง Technical SEO และบริหารแคมเปญ Search Ads ได้',
                            4 => 'วิเคราะห์คู่แข่งเชิงลึก เพิ่ม Organic Traffic อย่างเป็นระบบ และวัดผล ROI คอนเทนต์ได้',
                            5 => 'วางกลยุทธ์ Brand Storytelling และ Organic Growth Ecosystem ระดับองค์กรได้',
                        ],
                    ],
                    [
                        'slug' => 'hr-recruitment-labor-law',
                        'name' => 'การสรรหาบุคลากรและกฎหมายแรงงานไทย',
                        'description' => 'การคัดเลือก สัมภาษณ์ จัดทำสัญญาจ้าง และปฏิบัติตาม พ.ร.บ. คุ้มครองแรงงาน',
                        'levels' => [
                            1 => 'เข้าใจขั้นตอนการสรรหาพนักงานและสิทธิพื้นฐานตามกฎหมายแรงงาน',
                            2 => 'คัดกรองใบสมัคร นัดสัมภาษณ์ และจัดเตรียมเอกสารสัญญาจ้างเบื้องต้นได้',
                            3 => 'บริหารกระบวนการสรรหาครบวงจร จัดทำประกันสังคม และให้คำแนะนำด้านกฎระเบียบพนักงานได้',
                            4 => 'ออกแบบ Competency Interview, Employer Branding และจัดการข้อพิพาทแรงงานได้',
                            5 => 'วางกลยุทธ์กำลังคน (Workforce Planning) และนโยบาย HR Compliance ระดับองค์กรได้',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'engineering-operations',
                'name' => 'วิศวกรรมและการดำเนินงาน',
                'sort_order' => 5,
                'skills' => [
                    [
                        'slug' => 'lean-six-sigma',
                        'name' => 'Lean Manufacturing และ Six Sigma',
                        'description' => 'การลดความสูญเปล่า (7 Wastes), การปรับปรุงสายการผลิต และสถิติควบคุมกระบวนการ',
                        'levels' => [
                            1 => 'เข้าใจแนวคิด 5ส, 7 Wastes และหลักการปรับปรุงงานอย่างต่อเนื่อง (Kaizen)',
                            2 => 'เก็บข้อมูลเวลาการทำงาน (Time Study) และระบุจุดคอขวดในกระบวนการเบื้องต้นได้',
                            3 => 'ดำเนินโครงการปรับปรุงกระบวนการด้วย Value Stream Mapping และเครื่องมือ Six Sigma ได้',
                            4 => 'ออกแบบสมดุลสายการผลิต (Line Balancing) และลดต้นทุนการผลิตได้ตามเป้าหมาย',
                            5 => 'วางระบบ Operational Excellence และเป็นผู้นำโครงการ Lean Transformation ทั้งโรงงานได้',
                        ],
                    ],
                    [
                        'slug' => 'iso-quality-management',
                        'name' => 'ระบบบริหารคุณภาพ ISO 9001 และ QC 7 Tools',
                        'description' => 'การตรวจสอบคุณภาพ การวิเคราะห์สาเหตุรากเหง้า (RCA) และการจัดทำเอกสารระบบคุณภาพ',
                        'levels' => [
                            1 => 'เข้าใจหลักการควบคุมคุณภาพและเครื่องมือ QC 7 Tools พื้นฐาน',
                            2 => 'บันทึกข้อมูลการตรวจสอบคุณภาพและเขียนใบแจ้งปัญหา (CAR/NCR) เบื้องต้นได้',
                            3 => 'วิเคราะห์สาเหตุของเสียด้วย Fishbone/5-Why และตรวจติดตามภายใน (Internal Audit) ได้',
                            4 => 'วางแผนควบคุมคุณภาพ (Control Plan / FMEA) และประสานงานการตรวจประเมินจากภายนอกได้',
                            5 => 'ออกแบบและบริหารระบบมาตรฐานคุณภาพสากล (ISO 9001 / IATF 16949) ทั้งองค์กรได้',
                        ],
                    ],
                    [
                        'slug' => 'cad-engineering-drawing',
                        'name' => 'การเขียนแบบวิศวกรรม (AutoCAD / SolidWorks)',
                        'description' => 'การอ่านและเขียนแบบ 2D/3D การกำหนดค่าความคลาดเคลื่อน (GD&T) และประกอบชิ้นงาน',
                        'levels' => [
                            1 => 'อ่านแบบวิศวกรรม 2D และเข้าใจสัญลักษณ์มาตรฐานเบื้องต้นได้',
                            2 => 'เขียนแบบชิ้นส่วน 2D หรือขึ้นโมเดล 3D อย่างง่ายตามแบบร่างได้',
                            3 => 'ออกแบบโมเดล 3D Assembly พร้อมกำหนดขนาดและ GD&T สำหรับส่งผลิตจริงได้',
                            4 => 'วิเคราะห์ความแข็งแรงเบื้องต้น (Simulation) และปรับปรุงแบบเพื่อลดต้นทุนการผลิต (DFM) ได้',
                            5 => 'กำหนดมาตรฐาน CAD Library และทบทวนแบบวิศวกรรมซับซ้อนระดับโครงการได้',
                        ],
                    ],
                    [
                        'slug' => 'plc-automation-systems',
                        'name' => 'ระบบควบคุมอัตโนมัติและ PLC',
                        'description' => 'การเขียนโปรแกรม PLC, HMI, เซนเซอร์อุตสาหกรรม และระบบนิวแมติกส์',
                        'levels' => [
                            1 => 'เข้าใจหลักการทำงานของเซนเซอร์ รีเลย์ และวงจรควบคุมไฟฟ้าเบื้องต้น',
                            2 => 'อ่าน Ladder Diagram และตรวจเช็กสถานะ I/O ของ PLC เพื่อแก้ไขปัญหาเบื้องต้นได้',
                            3 => 'เขียนโปรแกรม PLC/HMI สำหรับควบคุมเครื่องจักรอัตโนมัติและทดสอบการทำงานได้',
                            4 => 'ออกแบบระบบควบคุมเครื่องจักรครบวงจร เชื่อมต่อ SCADA/IoT และปรับจูน PID ได้',
                            5 => 'วางสถาปัตยกรรมระบบอัตโนมัติทั้งสายการผลิตตามแนวทาง Industry 4.0 ได้',
                        ],
                    ],
                ],
            ],
            [
                'slug' => 'soft-skills',
                'name' => 'ทักษะการทำงานร่วมกันและสื่อสาร',
                'sort_order' => 6,
                'skills' => [
                    [
                        'slug' => 'agile-scrum-collaboration',
                        'name' => 'การทำงานแบบ Agile / Scrum',
                        'description' => 'การทำงานเป็น Sprint, การประเมินงาน, Daily Standup และ Retrospective',
                        'levels' => [
                            1 => 'เข้าใจแนวคิด Agile Manifesto และบทบาทในทีม Scrum พื้นฐาน',
                            2 => 'อัปเดตสถานะงานในบอร์ดและเข้าร่วมพิธีกรรมของ Scrum ได้อย่างมีประสิทธิภาพ',
                            3 => 'แตกงานย่อย ประเมินขนาดงาน (Story Point) และร่วมปรับปรุงกระบวนการทีมได้',
                            4 => 'เป็นผู้อำนวยความสะดวก (Scrum Master / Tech Lead) ขจัดอุปสรรคให้ทีมส่งมอบงานได้ต่อเนื่อง',
                            5 => 'วางระบบ Scaled Agile และปรับวัฒนธรรมการทำงานข้ามหลายทีมในองค์กรได้',
                        ],
                    ],
                    [
                        'slug' => 'technical-communication',
                        'name' => 'การสื่อสารและนำเสนอเชิงเทคนิค/ธุรกิจ',
                        'description' => 'การเขียนเอกสารอธิบายงาน การนำเสนอข้อมูลต่อผู้มีส่วนได้ส่วนเสีย และการประสานงานข้ามทีม',
                        'levels' => [
                            1 => 'สื่อสารความคืบหน้าและปัญหาที่พบให้หัวหน้างานทราบได้ชัดเจน',
                            2 => 'เขียนเอกสารสรุปงานและตอบอีเมล/แชทกับเพื่อนร่วมทีมได้อย่างเป็นระบบ',
                            3 => 'นำเสนอแนวคิดหรือผลการวิเคราะห์ต่อทีมอื่นที่ไม่ใช่สายงานเดียวกันให้เข้าใจได้',
                            4 => 'เจรจาต่อรองขอบเขตงานและโน้มน้าวผู้บริหารด้วยข้อมูลและเหตุผลได้',
                            5 => 'สื่อสารวิสัยทัศน์เชิงกลยุทธ์ระดับองค์กรและเป็นตัวแทนองค์กรต่อสาธารณะได้',
                        ],
                    ],
                    [
                        'slug' => 'problem-solving-critical-thinking',
                        'name' => 'การคิดวิเคราะห์และแก้ปัญหาอย่างเป็นระบบ',
                        'description' => 'การแยกแยะสาเหตุของปัญหา การตั้งสมมติฐาน และการตัดสินใจบนฐานข้อมูล',
                        'levels' => [
                            1 => 'ระบุอาการของปัญหาและค้นหาข้อมูลเบื้องต้นเพื่อขอคำแนะนำได้',
                            2 => 'แก้ไขปัญหาที่เกิดขึ้นซ้ำตามคู่มือหรือแนวทางที่มีอยู่ได้ด้วยตนเอง',
                            3 => 'วิเคราะห์หาสาเหตุที่แท้จริง (Root Cause) และเสนอทางเลือกในการแก้ไขมากกว่า 1 ทางได้',
                            4 => 'จัดการปัญหาเฉพาะหน้าที่มีความซับซ้อนสูงและวางมาตรการป้องกันระยะยาวได้',
                            5 => 'ออกแบบกรอบการตัดสินใจเชิงกลยุทธ์สำหรับปัญหาที่ไม่มีแบบแผนชัดเจนระดับองค์กรได้',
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

    private function seedKeywordsAndUnmappedTerms(User $admin): void
    {
        $employer = User::query()->where('email', 'hr@techcorp.local')->first();

        $backendRole = JobRole::query()->where('slug', 'backend-developer')->first();
        if ($backendRole !== null) {
            JobRole::query()->updateOrCreate(
                ['slug' => 'nodejs-backend-developer'],
                [
                    'job_role_category_id' => null,
                    'canonical_id' => $backendRole->id,
                    'name' => 'Node.js Backend Developer',
                    'description' => null,
                    'status' => ApprovalStatus::Approved,
                    'requested_by' => $employer?->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ],
            );
        }

        $sqlSkill = Skill::query()->where('slug', 'sql-relational-database')->first();
        if ($sqlSkill !== null) {
            Skill::query()->updateOrCreate(
                ['slug' => 'sql-keyword'],
                [
                    'skill_category_id' => null,
                    'canonical_id' => $sqlSkill->id,
                    'name' => 'SQL',
                    'description' => null,
                    'status' => ApprovalStatus::Approved,
                    'requested_by' => $employer?->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ],
            );
        }

        $restSkill = Skill::query()->where('slug', 'rest-api-design')->first();
        if ($restSkill !== null) {
            Skill::query()->updateOrCreate(
                ['slug' => 'rest-api-keyword'],
                [
                    'skill_category_id' => null,
                    'canonical_id' => $restSkill->id,
                    'name' => 'REST API',
                    'description' => null,
                    'status' => ApprovalStatus::Approved,
                    'requested_by' => $employer?->id,
                    'reviewed_by' => $admin->id,
                    'reviewed_at' => now(),
                ],
            );
        }

        // Unmapped terms awaiting Admin canonical grouping.
        Skill::query()->updateOrCreate(
            ['slug' => 'unmapped-laravel-13'],
            [
                'skill_category_id' => null,
                'canonical_id' => null,
                'name' => 'Laravel 13',
                'description' => null,
                'status' => ApprovalStatus::Pending,
                'requested_by' => $employer?->id,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ],
        );

        JobRole::query()->updateOrCreate(
            ['slug' => 'unmapped-ai-prompt-engineer'],
            [
                'job_role_category_id' => null,
                'canonical_id' => null,
                'name' => 'AI Prompt Engineer',
                'description' => null,
                'status' => ApprovalStatus::Pending,
                'requested_by' => $employer?->id,
                'reviewed_by' => null,
                'reviewed_at' => null,
            ],
        );
    }
}
