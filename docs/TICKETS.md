# แผนแบ่งงาน & Ticket Backlog (2 BE + 2 FE) — Admin Portal, Keyword Mapping & Landing Page

เอกสารนี้รวบรวมแผนแบ่งงาน ลำดับ Dependency กติกาป้องกัน Merge Conflict และรายละเอียด Acceptance Criteria ของทุก Ticket สำหรับทีม **Backend 2 คน (`BE-1`, `BE-2`)** และ **Frontend 2 คน (`FE-1`, `FE-2`)**

อ้างอิงจากสัญญากลางและกติกาของโปรเจกต์:
- สัญญา API ระบบผู้ดูแลระบบ (`DOC-01`): [`docs/api/admin.md`](./api/admin.md)
- สัญญา API หน้า Landing Page (`DOC-02`): [`docs/api/public-overview.md`](./api/public-overview.md)
- สัญญา API ที่เกี่ยวข้อง: [`auth.md`](./api/auth.md) · [`employer-job-postings.md`](./api/employer-job-postings.md) · [`skills.md`](./api/skills.md) · [`job-roles.md`](./api/job-roles.md)
- กติกาโปรเจกต์และมาตรฐานโค้ด: [`AGENTS.md`](../AGENTS.md) · [`CONTRIBUTING.md`](../CONTRIBUTING.md) · [`docs/CONVENTIONS.md`](./CONVENTIONS.md) · [`docs/DATA_DICTIONARY.md`](./DATA_DICTIONARY.md)

---

## สรุปกติการะบบหลักที่ทุกทีมต้องยึดตรงกัน

| หัวข้อ | กติกาที่ยืนยันแล้ว |
|---|---|
| **บริษัท & ประกาศงาน (Post-Moderation)** | สมัครผู้ประกอบการปุ๊บ `company.status = approved` ทันที / กดส่งประกาศงานปุ๊บ `posting.status = approved` ขึ้นเว็บทันที (ยกเลิกสถานะ `pending` และปุ่ม `withdraw` ของประกาศงาน) โดย Admin ดูแลย้อนหลังผ่าน **ระงับ/ปลดระงับบริษัท** และ **ถอดถอนประกาศงาน** (ตัดออกจากหน้าเว็บและสถิติทันที) |
| **พิมพ์ตำแหน่งงาน/ทักษะใหม่ตอนโพสต์ (Combobox)** | ผู้ประกอบการพิมพ์ค้นหาจากทั้งชื่อรายการกลางและคำพ้อง (`"JS (จัดอยู่ในกลุ่ม JavaScript)"`) หรือกดยืนยันคำที่พิมพ์ใหม่ (`job_role_name` / `skill_name`) ได้ทันที โดยบนหน้าประกาศงานจะ **คงคำดิบตามที่ผู้ประกอบการพิมพ์ไว้เสมอ** (`raw_job_role_name` / `raw_skill_name`) |
| **ระบบข้อมูลกลาง & คำพ้อง (`Canonical` / `Keywords`)** | คำใหม่ที่ยังไม่เคยมีในระบบจะเข้าคิว `unmapped` (`status = pending`) — **โพสต์แสดงบน Job Board ปกติ แต่พักทั้งโพสต์ไว้ยังไม่นับเข้าสถิติ** จนกว่า Admin จะจัดกลุ่มครบทุกคำในโพสต์นั้น (ผูกเป็นคำพ้องของรายการกลางเดิม / ตั้งเป็นรายการกลางใหม่ / สลับชื่อหลักของกลุ่ม / หรือกดปฏิเสธคำขยะซึ่งจะถอดสกิลขยะออกจากโพสต์ หรือถอดถอนโพสต์ถ้าเป็นตำแหน่งงานขยะอัตโนมัติ) |
| **ซ่อน `slug` จากหน้าจอ Admin** | ไม่ต้องมีช่องกรอก `slug` ในทุกฟอร์มของ Admin ระบบหลังบ้านสร้าง `slug` ที่ไม่ซ้ำให้อัตโนมัติ 100% ผ่าน `App\Support\SlugGenerator` |
| **Landing Page (`/`) & Cache** | Hero นับโพสต์ที่เปิดรับอยู่จริงบนเว็บ + นับเฉพาะรายการกลาง (ไม่นับคำพ้องซ้ำ), Top 6 ใช้ยอดสถิติเดียวกับ `/job-roles`, และสั่ง `Cache::forget('public_overview')` ทันทีทุกครั้งที่ข้อมูลเปลี่ยน |

> [!IMPORTANT]
> **ขอบเขตที่ยังไม่ทำในรอบนี้ (Out of Scope)**
> - ยังไม่ทำฟอร์มแก้ไข `skill_level_descriptions` ระดับ 1–5 ในหน้า Admin
> - ยังไม่แสดงรายการประกาศงานล่าสุดบนหน้า Landing Page `/` (รอทำพร้อมหน้า `/jobs`)

---

## 1. โครงสร้างการแบ่งทีมและความสมดุลของงาน

| บทบาท | ขอบเขตความรับผิดชอบหลัก | Tickets | Story Points |
|---|---|---|---:|
| **BE-1** | Schema Migration (`canonical_id`, `raw_*_name`), Analytics Engine (`RecalculateJobRoleStats`), Refactor Auth & Employer Auto-Publish + Inline Combobox, Admin Post-Moderation (Companies & Job Postings) | `BE-01`, `BE-02`, `BE-03` | **13 SP** |
| **BE-2** | Public Master Data (`keywords`) + Public Overview API, Admin Master Data CRUD + Keyword/Canonical Mapping & Swap (`Skills` & `Job Roles`), Admin Overview + Auth Guard Matrix | `BE-04`, `BE-05`, `BE-06`, `BE-07` | **14 SP** |
| **FE-1** | Admin Shell Migration + API Client/Mocks, Refactor Employer UI (Auto-Publish + Combobox พิมพ์คำใหม่), Admin Companies, Admin Job Postings, Admin Dashboard | `FE-01`, `FE-02`, `FE-03`, `FE-04`, `FE-05` | **15 SP** |
| **FE-2** | Public Landing Page (`/`), Admin Skills (รายการกลาง + คำพ้อง/สลับชื่อหลัก + คิวคำใหม่ + หมวดหมู่), Admin Job Roles (รายการกลาง + คำพ้อง/สลับชื่อหลัก + คิวคำใหม่ + หมวดหมู่) | `FE-06`, `FE-07`, `FE-08` | **14 SP** |
| **ทั้งทีม** | E2E Integration (`VITE_USE_MOCKS=false`), Manual Smoke Test ครบทุก Flow ใหม่ และ Quality Gate | `QA-01` | **3 SP** |

---

## 2. แผนผังลำดับการทำงานและ Dependency

```mermaid
flowchart LR
    subgraph P0["Phase 0: API Contracts"]
        DOC01["DOC-01: admin.md"]
        DOC02["DOC-02: public-overview.md"]
    end

    subgraph P1["Phase 1: Foundation"]
        BE01["BE-01: Migration + Canonical Stats + Admin Skeleton"]
        FE01["FE-01: Admin Shell + Routes + admin.js / admin.json"]
        FE06["FE-06: Landing Page /"]
    end

    subgraph P2["Phase 2: Employer Refactor & Master Data"]
        BE02["BE-02: Auth/Employer Auto-Publish + Combobox API"]
        BE04["BE-04: Public keywords + Public Overview API"]
        BE05["BE-05: Admin Skills + Keyword Mapping API"]
        FE02["FE-02: Employer Auto-Publish + Combobox UI"]
        FE07["FE-07: Admin Skills & Keywords UI"]
    end

    subgraph P3["Phase 3: Post-Moderation & Overview"]
        BE03["BE-03: Admin Companies & Job Postings API"]
        BE06["BE-06: Admin Job Roles + Keyword Mapping API"]
        BE07["BE-07: Admin Overview API + Guard Matrix"]
        FE03["FE-03: Admin Companies UI"]
        FE04["FE-04: Admin Job Postings UI"]
        FE05["FE-05: Admin Dashboard UI"]
        FE08["FE-08: Admin Job Roles & Keywords UI"]
    end

    subgraph P4["Phase 4: Integration"]
        QA01["QA-01: E2E Integration & Smoke Test"]
    end

    DOC01 --> BE01
    DOC01 --> FE01
    DOC02 --> FE06

    BE01 --> BE02
    BE01 --> BE03
    BE01 --> BE04
    BE01 --> BE05
    BE05 --> BE06
    BE03 --> BE07
    BE05 --> BE07
    BE06 --> BE07

    FE01 --> FE02
    FE01 --> FE03
    FE01 --> FE04
    FE01 --> FE05
    FE01 --> FE07
    FE07 --> FE08

    BE02 -. "wire real API" .-> FE02
    BE03 -. "wire real API" .-> FE03
    BE03 -. "wire real API" .-> FE04
    BE04 -. "wire real API" .-> FE06
    BE05 -. "wire real API" .-> FE07
    BE06 -. "wire real API" .-> FE08
    BE07 -. "wire real API" .-> FE05

    BE02 --> QA01
    BE07 --> QA01
    FE02 --> QA01
    FE03 --> QA01
    FE04 --> QA01
    FE05 --> QA01
    FE06 --> QA01
    FE08 --> QA01
```

---

## 3. Master Ticket Table (อัปเดตสถานะตามสาขา `dev` ล่าสุด)

| ID | Title | Owner | Status | Labels | Priority | SP | Blocked By | Branch |
|---|---|---|---|---|---|---:|---|---|
| `DOC-01` | เขียน API Contract ระบบ Admin (`docs/api/admin.md`) และอัปเดตสัญญาที่เกี่ยวข้อง | BE-1 & BE-2 | `Done` | `docs`, `admin` | P0 | 1 | — | `docs/api-admin-contract` |
| `DOC-02` | เขียน API Contract หน้า Landing Page (`docs/api/public-overview.md`) | BE-2 | `Done` | `docs`, `public` | P0 | 1 | — | `docs/api-public-overview-contract` |
| `BE-01` | สร้าง Migration ข้อมูลกลาง/คำพ้อง, อัปเดต `RecalculateJobRoleStats`, Slug Helper และโครง Admin Routes + Stats API | BE-1 | `Done (PR #16)` | `backend`, `admin`, `analytics` | P0 | 4 | `DOC-01` | `feature/be-canonical-foundation` |
| `BE-02` | ปรับระบบ Auth & Employer เป็นอนุมัติ/เผยแพร่ทันที และรองรับพิมพ์ตำแหน่ง/ทักษะใหม่ (Combobox API) | BE-1 | `Done (PR #19)` | `backend`, `employer` | P1 | 4 | `BE-01` | `feature/be-employer-autopublish-combobox` |
| `BE-03` | พัฒนา Admin Post-Moderation API (ระงับ/ปลดระงับบริษัท และรายการ/รายละเอียด/ถอดถอนประกาศงาน) | BE-1 | `Done (PR #21)` | `backend`, `admin` | P1 | 5 | `BE-01` | `feature/be-admin-post-moderation` |
| `BE-04` | อัปเดต Public Skills/Job Roles ให้ส่ง `keywords` และพัฒนา `GET /api/v1/public/overview` (+ Cache) | BE-2 | `Done (PR #22)` | `backend`, `public`, `analytics` | P1 | 3 | `BE-01`, `DOC-02` | `feature/be-public-keywords-overview` |
| `BE-05` | พัฒนา Admin Skill Categories & Skills API (CRUD + จัดกลุ่มคำพ้อง + สลับชื่อหลัก + ปฏิเสธและถอดสกิลขยะ) | BE-2 | `Done (PR #23)` | `backend`, `admin` | P1 | 5 | `BE-01` | `feature/be-admin-skills-keywords` |
| `BE-06` | พัฒนา Admin Job Role Categories & Job Roles API (CRUD + จัดกลุ่มคำพ้อง + สลับชื่อหลัก + ปฏิเสธและถอดถอนโพสต์) | BE-2 | `Ready` | `backend`, `admin` | P1 | 4 | `BE-05` | `feature/be-admin-job-roles-keywords` |
| `BE-07` | พัฒนา Admin Overview API (`GET /api/v1/admin/overview`) และชุดทดสอบ Auth/Role Guard ครบทุก Admin Route | BE-2 | `Backlog` | `backend`, `admin` | P2 | 2 | `BE-03`, `BE-05`, `BE-06` | `feature/be-admin-overview` |
| `FE-01` | ย้าย Admin Layout, เพิ่ม Routes/Sidebar/Icons และสร้าง `endpoints/admin.js` + `mocks/admin.json` | FE-1 | `Done (PR #18)` | `frontend`, `admin` | P0 | 2 | `DOC-01` | `feature/fe-admin-shell-setup` |
| `FE-02` | ปรับ UI Auth/Employer เป็นเผยแพร่ทันที และสร้าง Combobox พิมพ์ค้นหา/เพิ่มตำแหน่งงานและทักษะใหม่ตอนโพสต์ | FE-1 | `In Review (PR #20)` | `frontend`, `employer` | P1 | 5 | `FE-01` | `feature/fe-employer-autopublish-combobox` |
| `FE-03` | สร้างหน้า Admin จัดการและระงับ/ปลดระงับบริษัท (`/admin/companies`) | FE-1 | `Ready` | `frontend`, `admin` | P1 | 3 | `FE-01` | `feature/fe-admin-companies` |
| `FE-04` | สร้างหน้า Admin ตรวจและถอดถอนประกาศงานย้อนหลัง (`/admin/job-postings`) | FE-1 | `Ready` | `frontend`, `admin` | P1 | 3 | `FE-01` | `feature/fe-admin-job-postings` |
| `FE-05` | สร้างหน้า Admin Dashboard (`/admin`) และ Modal คำนวณสถิติใหม่ทั้งหมด | FE-1 | `Ready` | `frontend`, `admin`, `analytics` | P2 | 2 | `FE-01` | `feature/fe-admin-dashboard` |
| `FE-06` | สร้างหน้า Landing Page (`/`) เต็มรูปแบบ 5 Sections และเชื่อม `public-overview` | FE-2 | `Ready` | `frontend`, `public` | P1 | 4 | `DOC-02` | `feature/fe-landing-page` |
| `FE-07` | สร้างหน้า Admin จัดการทักษะ คำพ้อง คิวคำใหม่ และหมวดหมู่ทักษะ (`/admin/skills`) | FE-2 | `Ready` | `frontend`, `admin` | P1 | 5 | `FE-01` | `feature/fe-admin-skills` |
| `FE-08` | สร้างหน้า Admin จัดการตำแหน่งงาน คำพ้อง คิวคำใหม่ และหมวดหมู่สายงาน (`/admin/job-roles`) | FE-2 | `Backlog` | `frontend`, `admin` | P1 | 5 | `FE-07` | `feature/fe-admin-job-roles` |
| `QA-01` | E2E Integration (ปิด Mock Mode), Manual Smoke Test ทุก Flow และตรวจ Lint/Build/Test รวม | ทั้งทีม | `Backlog` | `qa`, `backend`, `frontend` | P1 | 3 | `BE-02`, `BE-07`, `FE-02`..`FE-06`, `FE-08` | `chore/admin-landing-qa-fixes` |

---

## 4. กติกาป้องกัน Merge Conflict (ไฟล์ที่ใช้ร่วมกัน)

| ไฟล์ที่ใช้ร่วมกัน | ทีม | กติกาการทำงาน |
|---|---|---|
| `routes/api.php` | BE-1, BE-2 | แยกบล็อก `// [BE-1]` และ `// [BE-2]` ภายใต้ `/api/v1/admin` ชัดเจน แก้เฉพาะบล็อกของงานตัวเอง |
| `app/Http/Requests/V1/Admin/*` & `SlugGenerator` | BE-1, BE-2 | `RejectReasonRequest` (`BE-01`) และ `SaveCategoryRequest`, `ListAdminTermsRequest`, `MapTermRequest`, `StoreKeywordRequest`, `SwapCanonicalRequest`, `AdminTermRejectResource` (`BE-05`) สร้างไว้กลางแล้ว ให้ `BE-06` นำไป reuse โดยห้ามสร้างซ้ำ |
| `routes/web.php`, `sidebar-nav.blade.php`, `icon.blade.php` | FE-1, FE-2 | จัดการเสร็จแล้วใน `FE-01` (หน้า Admin Page Shells อยู่ที่ `resources/views/pages/admin/*.blade.php`) |
| `resources/js/api/endpoints/admin.js` & `resources/js/mocks/admin.json` | FE-1, FE-2 | วางโครงครบทุกฟังก์ชันและ mock handlers แล้วใน `FE-01` — เรียกใช้งานผ่านฟังก์ชันที่ export ไว้ได้เลย |
| `resources/js/app.js` | FE-1, FE-2 | ต่างคนต่างเพิ่มบรรทัด register `Alpine.data(...)` ของตัวเองและ `git pull --rebase origin dev` ก่อนเปิด PR |

---

## 5. รายละเอียด Ticket รายใบ

---

### Phase 0: Shared API Contracts

#### `[DOC-01]` เขียน API Contract ระบบ Admin (`docs/api/admin.md`) และอัปเดตสัญญาที่เกี่ยวข้อง
- **Owner:** `BE-1` & `BE-2` | **Status:** `Done` | **Priority:** `P0 Urgent` | **Estimate:** `1 SP`
- **Files:** `docs/api/admin.md`, `docs/api/auth.md`, `docs/api/employer-job-postings.md`, `docs/api/skills.md`, `docs/api/job-roles.md`, `docs/DATA_DICTIONARY.md`

#### `[DOC-02]` เขียน API Contract หน้า Landing Page (`docs/api/public-overview.md`)
- **Owner:** `BE-2` | **Status:** `Done` | **Priority:** `P0 Urgent` | **Estimate:** `1 SP`
- **Files:** `docs/api/public-overview.md`

---

### Backend — BE-1 (13 SP)

#### `[BE-01]` สร้าง Migration ข้อมูลกลาง/คำพ้อง, อัปเดต `RecalculateJobRoleStats`, Slug Helper และโครง Admin Routes + Stats API
- **Owner:** `BE-1` | **Reviewer:** `BE-2` | **Status:** `Done (PR #16)` | **Priority:** `P0 Urgent` | **Estimate:** `4 SP`
- **Branch:** `feature/be-canonical-foundation` | **Blocked By:** `DOC-01`
- **Scope / Files:**
  - `[NEW] database/migrations/2026_12_25_000001_add_canonical_mapping_and_raw_names.php`
  - `[MODIFY] app/Models/Skill.php`, `JobRole.php`, `JobPosting.php`
  - `[NEW] app/Support/SlugGenerator.php`
  - `[MODIFY] app/Actions/Analytics/RecalculateJobRoleStats.php`
  - `[MODIFY] database/seeders/DatabaseSeeder.php`, `JobPostingSeeder.php`
  - `[MODIFY] routes/api.php`
  - `[NEW] app/Http/Requests/V1/Admin/RejectReasonRequest.php`, `RecalculateStatsRequest.php`
  - `[NEW] app/Actions/Admin/RecalculateAdminStats.php`, `app/Http/Resources/V1/Admin/StatsRecalculateResource.php`, `app/Http/Controllers/Api/V1/Admin/StatsController.php`
  - `[NEW] tests/Feature/Api/V1/Admin/StatsRecalculateTest.php`
- **Acceptance Criteria:**
  - [x] `php artisan migrate:fresh --seed` รันผ่านไม่มี error
  - [x] โพสต์ที่มีตำแหน่งงานหรือสกิล `pending` แม้แต่ 1 ตัว **ไม่ถูกนับเข้าตารางสถิติ** จนกว่าจะกลายเป็น `approved` ครบทุกตัว
  - [x] โพสต์ของบริษัทที่ `status = rejected` ไม่ถูกนับเข้าตารางสถิติ
  - [x] โพสต์เดียวที่แนบ 2 คำพ้องของสกิลกลางเดียวกัน นับ `posting_count` เพียง 1 ครั้งโดยใช้ `max(required_level)`
  - [x] `POST /api/v1/admin/stats/recalculate` ทำงานถูกต้องและผ่าน `php artisan test` + `composer lint:test`

---

#### `[BE-02]` ปรับระบบ Auth & Employer เป็นอนุมัติ/เผยแพร่ทันที และรองรับพิมพ์ตำแหน่ง/ทักษะใหม่ (Combobox API)
- **Owner:** `BE-1` | **Reviewer:** `BE-2` | **Status:** `Done (PR #19)` | **Priority:** `P1 High` | **Estimate:** `4 SP`
- **Branch:** `feature/be-employer-autopublish-combobox` | **Blocked By:** `BE-01`
- **Scope / Files:**
  - `[MODIFY] app/Actions/Auth/RegisterEmployer.php`, `app/Policies/JobPostingPolicy.php`
  - `[MODIFY] routes/api.php` + `[DELETE] app/Actions/Employer/WithdrawJobPosting.php`
  - `[MODIFY] app/Http/Requests/Api/V1/Employer/Concerns/ValidatesJobPostingPayload.php`
  - `[NEW] app/Actions/Employer/ResolvePostingTerms.php`
  - `[MODIFY] app/Actions/Employer/CreateJobPosting.php`, `UpdateJobPosting.php`, `SubmitJobPosting.php`, `CloseJobPosting.php`, `DeleteJobPosting.php`, `ListEmployerJobPostings.php`, `FindEmployerJobPosting.php`
  - `[MODIFY] app/Http/Resources/V1/Employer/EmployerJobPostingSummaryResource.php`, `EmployerJobPostingDetailResource.php`
  - `[MODIFY]` ชุดทดสอบ Feature Tests ของ Auth & Employer ทั้งหมด
- **Acceptance Criteria:**
  - [x] สมัครผู้ประกอบการใหม่ได้ `company.status.value === "approved"` ทันที
  - [x] ส่งประกาศด้วย `action = "submit"` ได้ `status.value === "approved"` และ `approved_at !== null` ทันที
  - [x] พิมพ์ชื่อซ้ำกับรายการที่มีอยู่แล้ว (case-insensitive) ระบบผูก `id` เดิมโดยไม่สร้างแถว `pending` ซ้ำ และคงตัวสะกดตามที่พิมพ์ใน `raw_*_name`
  - [x] พิมพ์คำใหม่ที่ไม่เคยมีในระบบ ระบบสร้างแถว `pending` ใหม่ แสดงบนโพสต์ได้ทันที และ `is_counted_in_stats: false`
  - [x] พิมพ์คำที่เคยถูก Admin `rejected` หรือ Soft Delete ระบบตอบ `422 VALIDATION_ERROR`

---

#### `[BE-03]` พัฒนา Admin Post-Moderation API (Companies & Job Postings)
- **Owner:** `BE-1` | **Reviewer:** `BE-2` | **Status:** `Done (PR #21)` | **Priority:** `P1 High` | **Estimate:** `5 SP`
- **Branch:** `feature/be-admin-post-moderation` | **Blocked By:** `BE-01`
- **Scope / Files:**
  - `[MODIFY] routes/api.php` (บล็อก `BE-1`: Companies & Job Postings)
  - `[NEW] app/Http/Requests/V1/Admin/ListAdminCompaniesRequest.php`, `ListAdminJobPostingsRequest.php`
  - `[NEW] app/Http/Controllers/Api/V1/Admin/CompanyController.php`, `JobPostingController.php`
  - `[NEW] app/Actions/Admin/ListCompanies.php`, `FindAdminCompany.php`, `SuspendCompany.php`, `RestoreCompany.php`
  - `[NEW] app/Actions/Admin/ListAdminJobPostings.php`, `FindAdminJobPosting.php`, `RejectAdminJobPosting.php`
  - `[NEW] app/Http/Resources/V1/Admin/AdminCompanyResource.php`, `AdminCompanyDetailResource.php`, `AdminCompanyModerationResource.php`, `AdminJobPostingResource.php`, `AdminJobPostingDetailResource.php`, `AdminJobPostingModerationResource.php`
  - `[NEW] tests/Feature/Api/V1/Admin/CompanyModerationTest.php`, `JobPostingModerationTest.php`
- **Acceptance Criteria:**
  - [x] `POST /admin/companies/{company}/suspend` ระงับบริษัท ถอดถอนโพสต์ที่ `approved` ทั้งหมด คืน `unpublished_postings_count` และตัดโพสต์ทั้งหมดของบริษัทนั้นออกจากสถิติทันที
  - [x] `POST /admin/companies/{company}/restore` ปลดระงับบริษัทกลับเป็น `approved` ได้
  - [x] `GET /admin/job-postings` และ `GET /admin/job-postings/{id}` ซ่อนฉบับร่าง `draft` ทั้งหมด (`404` ถ้ายิงดู `draft`) และกรอง `mapping = counted | pending_mapping` ได้
  - [x] `POST /admin/job-postings/{id}/reject` ถอดถอนได้ทั้งโพสต์ `approved` และ `closed` พร้อมล้าง `approved_at = null` และคำนวณสถิติใหม่

---

### Backend — BE-2 (14 SP)

#### `[BE-04]` อัปเดต Public Skills/Job Roles ให้ส่ง `keywords` และพัฒนา `GET /api/v1/public/overview`
- **Owner:** `BE-2` | **Reviewer:** `BE-1` | **Status:** `Done (PR #22)` | **Priority:** `P1 High` | **Estimate:** `3 SP`
- **Branch:** `feature/be-public-keywords-overview` | **Blocked By:** `BE-01`, `DOC-02`
- **Scope / Files:**
  - `[MODIFY] app/Models/JobRole.php` (`scopeWithTotalApprovedPostings`)
  - `[MODIFY] app/Actions/Public/ListApprovedSkills.php`, `ListJobRoles.php`
  - `[MODIFY] app/Http/Resources/V1/SkillOptionResource.php`, `JobRoleSummaryResource.php`
  - `[MODIFY] routes/api.php` (`GET /api/v1/public/overview`)
  - `[NEW] app/Actions/Public/GetPublicOverview.php`, `app/Http/Controllers/Api/V1/Public/OverviewController.php`, `app/Http/Resources/V1/PublicOverviewResource.php`
  - `[MODIFY] tests/Feature/Api/V1/Public/MasterDataTest.php`, `[NEW] tests/Feature/Api/V1/Public/OverviewTest.php`
- **Acceptance Criteria:**
  - [x] `GET /public/skills` และ `GET /public/job-roles` คืนเฉพาะรายการกลางพร้อม `keywords` และค้นหาคำพ้องด้วย `?q=` เจอรายการกลางที่ถูกต้อง
  - [x] `GET /public/overview` คืน `counts` 4 ค่า (นับเฉพาะรายการกลาง ไม่นับคำพ้องซ้ำ) และ `top_job_roles` 6 อันดับแรกตรงตาม `docs/api/public-overview.md`

---

#### `[BE-05]` พัฒนา Admin Skill Categories & Skills API (CRUD + Keyword Mapping + Swap + Reject)
- **Owner:** `BE-2` | **Reviewer:** `BE-1` | **Status:** `Done (PR #23)` | **Priority:** `P1 High` | **Estimate:** `5 SP`
- **Branch:** `feature/be-admin-skills-keywords` | **Blocked By:** `BE-01`
- **Scope / Files:**
  - `[MODIFY] routes/api.php` (บล็อก `BE-2`: Skill Categories & Skills)
  - `[NEW] app/Http/Controllers/Api/V1/Admin/SkillCategoryController.php`, `SkillController.php`
  - `[NEW] app/Http/Requests/V1/Admin/SaveCategoryRequest.php`, `ListAdminTermsRequest.php`, `SaveSkillRequest.php`, `MapTermRequest.php`, `StoreKeywordRequest.php`, `SwapCanonicalRequest.php` *(reusable กับ `BE-06`)*
  - `[NEW] app/Actions/Admin/Skills/*` (`SkillSupport`, `ListSkillCategories`, `SaveSkillCategory`, `DeleteSkillCategory`, `ListAdminSkills`, `SaveAdminSkill`, `DeleteAdminSkill`, `MapAdminSkill`, `AddSkillKeyword`, `RemoveSkillKeyword`, `SwapCanonicalSkill`, `RejectUnmappedSkill`)
  - `[NEW] app/Http/Resources/V1/Admin/AdminSkillCategoryResource.php`, `AdminSkillResource.php`, `AdminUnmappedSkillResource.php`, `AdminTermRejectResource.php`
  - `[NEW] tests/Feature/Api/V1/Admin/SkillManagementTest.php`
- **Acceptance Criteria:**
  - [x] หมวดหมู่สร้าง/แก้ไขโดยไม่ต้องส่ง `slug` และบล็อก `DELETE` ด้วย `409` หากมี `skills()->withTrashed()->exists()`
  - [x] `GET /admin/skills` สลับ `group = canonical | unmapped` พร้อม `meta.group_counts` และค้น `?q=` ลึกถึง `keywords`
  - [x] `POST /{skill}/map` รองรับทั้ง `promote_canonical` และ `map_keyword` (ย้ายลูกเป็น 1 ชั้นเสมอ) และดึงโพสต์ที่รอคำนี้อยู่เข้าสถิติทันที
  - [x] `POST /{skill}/keywords`, `DELETE /{skill}/keywords/{keyword}` (ถ้ามีโพสต์ใช้อยู่ให้ปลดกลับเป็น `pending` ไม่ทำคำดิบหาย) และ `POST /{skill}/swap-canonical` สลับชื่อหลักของกลุ่มพร้อมย้าย `skill_level_descriptions` ได้ถูกต้อง
  - [x] `POST /{skill}/reject` ถอดสกิลขยะออกจาก `job_posting_skill` อัตโนมัติและคำนวณสถิติใหม่ให้สกิลที่เหลือในโพสต์นับเข้าสถิติได้ทันที

---

#### `[BE-06]` พัฒนา Admin Job Role Categories & Job Roles API (CRUD + Keyword Mapping + Swap + Reject)
- **Owner:** `BE-2` | **Reviewer:** `BE-1` | **Status:** `Ready` | **Priority:** `P1 High` | **Estimate:** `4 SP`
- **Branch:** `feature/be-admin-job-roles-keywords` | **Blocked By:** `BE-05`
- **Scope / Files:**
  - `[MODIFY] routes/api.php` (บล็อก `BE-2`: Job Role Categories & Job Roles)
  - `[NEW] app/Http/Controllers/Api/V1/Admin/JobRoleCategoryController.php`, `JobRoleController.php`
  - `[NEW] app/Http/Requests/V1/Admin/SaveJobRoleRequest.php` *(ส่วน Request อื่น reuse จาก `BE-05` และ `RejectReasonRequest` จาก `BE-01`)*
  - `[NEW] app/Actions/Admin/JobRoles/*` (`JobRoleSupport`, `ListJobRoleCategories`, `SaveJobRoleCategory`, `DeleteJobRoleCategory`, `ListAdminJobRoles`, `SaveAdminJobRole`, `DeleteAdminJobRole`, `MapAdminJobRole`, `AddJobRoleKeyword`, `RemoveJobRoleKeyword`, `SwapCanonicalJobRole`, `RejectUnmappedJobRole`)
  - `[NEW] app/Http/Resources/V1/Admin/AdminJobRoleCategoryResource.php`, `AdminJobRoleResource.php`, `AdminUnmappedJobRoleResource.php` *(และใช้ `AdminTermRejectResource` ร่วมกับ `BE-05`)*
  - `[NEW] tests/Feature/Api/V1/Admin/JobRoleManagementTest.php`
- **Acceptance Criteria:**
  - [ ] ทำงานคู่ขนานครบทุก Endpoint ตามหมวดที่ 5 ของ [`docs/api/admin.md`](./api/admin.md)
  - [ ] `DELETE /admin/job-role-categories/{id}` ตอบ `409` หากยังมี `jobRoles()->withTrashed()->exists()`
  - [ ] `POST /admin/job-roles/{jobRole}/reject` บังคับ `rejection_reason` (ผ่าน `RejectReasonRequest`) และ **ถอดถอนประกาศงานทั้งหมดที่ไม่ใช่ `draft` ซึ่งใช้ตำแหน่งงานขยะนั้นออกจากหน้าเว็บอัตโนมัติ** (`status = rejected`, `approved_at = null`, `reviewed_by`, `rejection_reason`) พร้อมคืน `unpublished_postings_count`
  - [ ] ผ่าน Feature Tests และ `composer lint:test`

---

#### `[BE-07]` พัฒนา Admin Overview API & ชุดทดสอบ Auth/Role Guard รวม
- **Owner:** `BE-2` | **Reviewer:** `BE-1` | **Status:** `Backlog` | **Priority:** `P2 Medium` | **Estimate:** `2 SP`
- **Branch:** `feature/be-admin-overview` | **Blocked By:** `BE-03`, `BE-05`, `BE-06`
- **Scope / Files:**
  - `[MODIFY] routes/api.php` (`GET /api/v1/admin/overview`)
  - `[NEW] app/Http/Controllers/Api/V1/Admin/OverviewController.php`, `app/Actions/Admin/GetAdminOverview.php`, `app/Http/Resources/V1/Admin/AdminOverviewResource.php`
  - `[NEW] tests/Feature/Api/V1/Admin/OverviewAndGuardMatrixTest.php`
- **Acceptance Criteria:**
  - [ ] คืน `queues`, `totals`, `recent_unmapped_skills`, `recent_unmapped_job_roles`, `recent_companies`, `recent_job_postings` ตรงตามหมวด 1.1 ของ [`docs/api/admin.md`](./api/admin.md)
  - [ ] Matrix test ตรวจครบทุก Admin Route ว่า Guest → `401` และ Employer → `403`

---

### Frontend — FE-1 (15 SP)

#### `[FE-01]` ย้าย Admin Layout, เพิ่ม Routes/Sidebar/Icons และวางโครง `admin.js` + `admin.json`
- **Owner:** `FE-1` | **Reviewer:** `FE-2` | **Status:** `Done (PR #18)` | **Priority:** `P0 Urgent` | **Estimate:** `2 SP`
- **Branch:** `feature/fe-admin-shell-setup` | **Blocked By:** `DOC-01`
- **Scope / Files:**
  - `[DELETE] resources/views/layouts/admin.blade.php`
  - `[MODIFY] routes/web.php`, `resources/views/components/dashboard/sidebar-nav.blade.php`, `resources/views/components/ui/icon.blade.php`
  - `[MODIFY] resources/views/pages/admin/dashboard.blade.php` + `[NEW] companies.blade.php`, `job-postings.blade.php`, `skills.blade.php`, `job-roles.blade.php`
  - `[NEW] resources/js/api/endpoints/admin.js`, `resources/js/mocks/admin.json`

---

#### `[FE-02]` ปรับ UI Auth/Employer เป็นเผยแพร่ทันที และสร้าง Combobox พิมพ์ค้นหา/เพิ่มตำแหน่งงานและทักษะใหม่
- **Owner:** `FE-1` | **Reviewer:** `FE-2` | **Status:** `In Review (PR #20)` | **Priority:** `P1 High` | **Estimate:** `5 SP`
- **Branch:** `feature/fe-employer-autopublish-combobox` | **Blocked By:** `FE-01`
- **Scope / Files:**
  - `[MODIFY]` หน้าและ JS ของ Employer (`dashboard.blade.php`, `job-postings/index.blade.php`, `components/employer/job-posting-form.blade.php`, `company-status-banner.blade.php`, `employerJobPostingList.js`, `employerJobPostingForm.js`, `endpoints/employerJobPostings.js`, และไฟล์ mocks ของ auth/employer/skills/job-roles)
- **Acceptance Criteria:**
  - [ ] ตัดแท็บ `รอตรวจสอบ (pending)` และปุ่ม `ดึงกลับเป็นฉบับร่าง (withdraw)` ออกจากหน้า Employer; ปรับข้อความปุ่มส่งเป็น **"เผยแพร่ประกาศงาน"** (และแบนเนอร์บริษัทแสดงเฉพาะกรณีถูกระงับ `rejected`)
  - [ ] ช่องเลือก **ตำแหน่งงาน** และ **ทักษะ** เป็น **Combobox พิมพ์ค้นหาได้** แสดงทั้งชื่อกลางและคำพ้อง `"JS (จัดอยู่ในกลุ่ม JavaScript)"` หรือกดยืนยันคำที่พิมพ์ใหม่ (`job_role_name` / `skill_name`) ได้ทันที
  - [ ] แสดงป้ายสถานะย่อยเมื่อประกาศเผยแพร่แล้วแต่อยู่ระหว่างรอจัดหมวดคำใหม่เข้าสถิติ (`is_counted_in_stats === false`)
  - [ ] Accessible ครบถ้วน ใช้ `x-text` เท่านั้น และผ่าน `npm run format:check` + `npm run build`

---

#### `[FE-03]` สร้างหน้า Admin จัดการและระงับ/ปลดระงับบริษัท (`/admin/companies`)
- **Owner:** `FE-1` | **Reviewer:** `FE-2` | **Status:** `Ready` | **Priority:** `P1 High` | **Estimate:** `3 SP`
- **Branch:** `feature/fe-admin-companies` | **Blocked By:** `FE-01`
- **Scope / Files:**
  - `[MODIFY] resources/views/pages/admin/companies.blade.php`
  - `[NEW] resources/js/components/adminCompanies.js`
  - `[MODIFY] resources/js/app.js`
- **Acceptance Criteria:**
  - [ ] แท็บสถานะ (`ทั้งหมด`, `ใช้งานปกติ`, `ถูกระงับ`) พร้อมตัวเลข `meta.status_counts`, ค้นหา, ตาราง และ Modal ดูรายละเอียด
  - [ ] Modal ยืนยัน **ระงับบริษัท** บังคับกรอกเหตุผล พร้อมแสดงคำเตือนชัดเจนว่าจะถอดถอนประกาศที่เปิดอยู่กี่รายการ (`published_postings_count`) และตัดประกาศทั้งหมดของบริษัทนี้ออกจากสถิติทันที + ปุ่ม **ปลดระงับ** สำหรับบริษัทที่ถูกระงับ
  - [ ] รองรับ `loading`, `empty`, `error`, `ready`

---

#### `[FE-04]` สร้างหน้า Admin ตรวจและถอดถอนประกาศงานย้อนหลัง (`/admin/job-postings`)
- **Owner:** `FE-1` | **Reviewer:** `FE-2` | **Status:** `Ready` | **Priority:** `P1 High` | **Estimate:** `3 SP`
- **Branch:** `feature/fe-admin-job-postings` | **Blocked By:** `FE-01`
- **Scope / Files:**
  - `[MODIFY] resources/views/pages/admin/job-postings.blade.php`
  - `[NEW] resources/js/components/adminJobPostings.js`
  - `[MODIFY] resources/js/app.js`
- **Acceptance Criteria:**
  - [ ] แท็บสถานะ (`ทั้งหมด`, `เผยแพร่แล้ว`, `ปิดรับสมัคร`, `ถูกถอดถอน`) + ตัวกรองสถานะการเข้าสถิติ (`นับเข้าสถิติแล้ว` / `รอจัดกลุ่มคำใหม่`) + ค้นหา
  - [ ] Modal Preview รายละเอียดประกาศงานครบทุกฟิลด์พร้อมทักษะระดับ 1–5 (แสดงป้ายเตือนคำที่ยัง `is_mapped === false`)
  - [ ] ปุ่ม **ถอดถอนประกาศ** (แสดงทั้งสถานะ `approved` และ `closed`) เปิด Modal บังคับกรอกเหตุผลพร้อมคำเตือนว่าจะตัดออกจากหน้าเว็บและสถิติทันที

---

#### `[FE-05]` สร้างหน้า Admin Dashboard (`/admin`) และ Modal คำนวณสถิติใหม่
- **Owner:** `FE-1` | **Reviewer:** `FE-2` | **Status:** `Ready` | **Priority:** `P2 Medium` | **Estimate:** `2 SP`
- **Branch:** `feature/fe-admin-dashboard` | **Blocked By:** `FE-01`
- **Scope / Files:**
  - `[MODIFY] resources/views/pages/admin/dashboard.blade.php`
  - `[NEW] resources/js/components/adminDashboard.js`
  - `[MODIFY] resources/js/app.js`
- **Acceptance Criteria:**
  - [ ] การ์ดด่วนแสดงคิวคำใหม่รอจัดกลุ่ม (`unmapped_skills`, `unmapped_job_roles`, `postings_pending_mapping` กดลิงก์ไปแท็บจัดกลุ่มได้ทันที) + การ์ดสรุปยอดรวมระบบ
  - [ ] กล่องรายการด่วน 2 ส่วน: (1) คำใหม่รอจัดกลุ่มล่าสุด และ (2) บริษัทสมัครใหม่ & ประกาศงานล่าสุดอย่างละ 5 รายการสำหรับตรวจ Post-Moderation
  - [ ] ปุ่ม **"คำนวณสถิติใหม่ทั้งหมด"** พร้อม `<x-ui.modal>` ยืนยันและ Toast แจ้งผล

---

### Frontend — FE-2 (14 SP)

#### `[FE-06]` สร้างหน้า Landing Page (`/`) เต็มรูปแบบ 5 Sections
- **Owner:** `FE-2` | **Reviewer:** `FE-1` | **Status:** `Ready` | **Priority:** `P1 High` | **Estimate:** `4 SP`
- **Branch:** `feature/fe-landing-page` | **Blocked By:** `DOC-02`
- **Scope / Files:**
  - `[MODIFY] resources/views/pages/public/home.blade.php`
  - `[NEW] resources/js/api/endpoints/publicOverview.js`, `resources/js/mocks/public-overview.json`, `resources/js/components/landingOverview.js`
  - `[MODIFY] resources/js/app.js`
- **Acceptance Criteria:**
  - [ ] ครบ 5 Sections: (1) Hero + ตัวเลขจริง 4 ค่า, (2) Top 6 Job Roles ลิงก์ไป `/job-roles?role=<slug>`, (3) วิธีใช้งาน 2 กลุ่มผู้ใช้, (4) มาตรฐานสเกลทักษะ 1–5 (`--color-level-1..5`), (5) Bottom CTA Banner
  - [ ] ใช้ `@theme` semantic tokens เท่านั้น รองรับ `loading`, `empty`, `error`, `ready` และ Responsive มือถือ/เดสก์ท็อป

---

#### `[FE-07]` สร้างหน้า Admin จัดการทักษะ คำพ้อง คิวคำใหม่ และหมวดหมู่ทักษะ (`/admin/skills`)
- **Owner:** `FE-2` | **Reviewer:** `FE-1` | **Status:** `Ready` | **Priority:** `P1 High` | **Estimate:** `5 SP`
- **Branch:** `feature/fe-admin-skills` | **Blocked By:** `FE-01`
- **Scope / Files:**
  - `[MODIFY] resources/views/pages/admin/skills.blade.php`
  - `[NEW] resources/js/components/adminSkills.js`
  - `[MODIFY] resources/js/app.js`
- **Acceptance Criteria:**
  - [ ] ประกอบด้วย **3 แท็บหลัก**:
    1. **รายการกลาง (`canonical`)**: ค้นหา/กรองหมวดหมู่, สร้าง/แก้ไข/ลบรายการกลาง (**ไม่มีช่อง `slug`**), ดูและเพิ่ม/ลบ **คำพ้อง (`keywords`)**, ปุ่ม **สลับคำพ้องขึ้นเป็นชื่อรายการกลางหลัก (`swap-canonical`)**, และปุ่มยุบรวมเข้ากับรายการกลางอื่น
    2. **คำใหม่รอจัดกลุ่ม (`unmapped` พร้อม Badge ตัวเลข)**: แสดงบริษัทที่พิมพ์และจำนวนโพสต์ที่รออยู่ พร้อมปุ่ม **(ก) ผูกเป็นคำพ้องของรายการกลางเดิม**, **(ข) ตั้งเป็นรายการกลางใหม่ (เลือกหมวดหมู่)**, และ **(ค) ปฏิเสธคำขยะ** (แสดงคำเตือนว่าจะถอดคำนี้ออกจากประกาศงานอัตโนมัติ)
    3. **หมวดหมู่ทักษะ**: ตารางพร้อม `canonical_skills_count`, เพิ่ม/แก้ไข/ลบ (ไม่มีช่อง `slug`) และแสดงข้อความแจ้งเตือนเมื่อติด `409`
  - [ ] รองรับ `loading`, `empty`, `error`, `ready` และ accessible modals/forms ครบถ้วน

---

#### `[FE-08]` สร้างหน้า Admin จัดการตำแหน่งงาน คำพ้อง คิวคำใหม่ และหมวดหมู่สายงาน (`/admin/job-roles`)
- **Owner:** `FE-2` | **Reviewer:** `FE-1` | **Status:** `Backlog` | **Priority:** `P1 High` | **Estimate:** `5 SP`
- **Branch:** `feature/fe-admin-job-roles` | **Blocked By:** `FE-07`
- **Scope / Files:**
  - `[MODIFY] resources/views/pages/admin/job-roles.blade.php`
  - `[NEW] resources/js/components/adminJobRoles.js`
  - `[MODIFY] resources/js/app.js`
- **Acceptance Criteria:**
  - [ ] ใช้แพทเทิร์น 3 แท็บเดียวกับ `FE-07` (`รายการกลาง + คำพ้อง/สลับชื่อหลัก`, `คำใหม่รอจัดกลุ่ม`, `หมวดหมู่สายงาน`) โดยไม่มีช่อง `slug`
  - [ ] **จุดต่างสำคัญในแท็บคำใหม่รอจัดกลุ่ม:** ปุ่ม **ปฏิเสธคำตำแหน่งงานขยะ** ต้องเปิด Modal บังคับกรอก `rejection_reason` พร้อมแสดงคำเตือนชัดเจนว่า **"ประกาศงานที่ใช้ชื่อตำแหน่งงานนี้จะถูกถอดถอนออกจากหน้าเว็บอัตโนมัติ"**
  - [ ] รองรับ `loading`, `empty`, `error`, `ready` และผ่าน `format:check` + `build`

---

### Integration & Verification — ทั้งทีม (3 SP)

#### `[QA-01]` End-to-End Integration (ปิด Mock Mode), Manual Smoke Test และ Final Quality Gate
- **Owner:** `ทั้งทีม` *(Lead: `BE-1` + `FE-1`)* | **Status:** `Backlog` | **Priority:** `P1 High` | **Estimate:** `3 SP`
- **Branch:** `chore/admin-landing-qa-fixes` | **Blocked By:** `BE-02`, `BE-07`, `FE-02`..`FE-06`, `FE-08`
- **Manual Smoke Test Checklist:**
  - [ ] 1. สมัครผู้ประกอบการใหม่ → Login แล้วสร้างประกาศงานโดยผสมทั้ง **เลือกสกิลคำพ้องที่มีอยู่** และ **พิมพ์สกิลใหม่ที่ไม่เคยมีในระบบ** → กดเผยแพร่แล้วโพสต์ขึ้นทันที คำดิบแสดงตรงตามที่พิมพ์ และยังไม่ถูกนับเข้าสถิติหน้า `/job-roles`
  - [ ] 2. Login Admin → หน้า `/admin` เห็นคำใหม่ในคิวรอจัดกลุ่ม → กดเข้าไปผูกคำใหม่เข้ากับรายการกลาง (และทดสอบสลับชื่อหลัก `swap-canonical`) → ตรวจหน้า `/job-roles` ว่าโพสต์เมื่อครู่ถูกนับเข้าสถิติทันที แต่บนโพสต์ยังแสดงคำดิบเดิม
  - [ ] 3. ทดสอบผู้ประกอบการคนถัดไปพิมพ์คำพ้องเดิมใน Combobox → เห็นตัวเลือก `"<คำพ้อง> (จัดอยู่ในกลุ่ม <รายการกลาง>)"` และโพสต์นับเข้าสถิติทันทีโดยไม่เข้าคิว Admin ซ้ำ
  - [ ] 4. ทดสอบ Admin ปฏิเสธสกิลที่พิมพ์มั่ว (สกิลถูกถอดจากโพสต์อัตโนมัติ) และปฏิเสธตำแหน่งงานที่พิมพ์มั่ว (โพสต์ถูกถอดถอนพร้อมเหตุผล)
  - [ ] 5. ทดสอบ Post-Moderation: ถอดถอนประกาศงานรายใบ และระงับ/ปลดระงับบริษัท → ตรวจผลกระทบต่อสถิติและแบนเนอร์ฝั่งผู้ประกอบการ
  - [ ] 6. ทดสอบปุ่ม **"คำนวณสถิติใหม่ทั้งหมด"** บน `/admin` และตรวจหน้า Landing Page `/` ทั้งมือถือและเดสก์ท็อปว่าตัวเลข Hero และ Top 6 อัปเดตทันทีโดยไม่ติด Cache ค้าง
- **Automated Gate Commands:**
  ```sh
  docker compose exec -T app php artisan test
  docker compose exec -T app composer lint:test
  docker compose run --rm node npm run format:check
  docker compose run --rm node npm run build
  ```
