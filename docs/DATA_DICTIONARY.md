# Data Dictionary — IT-Job-Path

เอกสารพจนานุกรมข้อมูล (Data Dictionary) ของฐานข้อมูลโปรเจกต์ **IT-Job-Path** (MySQL 8.0 / Laravel 13) รวบรวมจากไฟล์ migration ใน `database/migrations/` และ backed enum ใน `app/Enums/`

---

## ภาพรวมความสัมพันธ์ (ER Diagram — Domain Tables)

```mermaid
erDiagram
    companies ||--o{ users : "has members"
    companies ||--o{ job_postings : "owns"
    users ||--o{ companies : "reviewed_by"
    users ||--o{ job_roles : "requested_by / reviewed_by"
    users ||--o{ skills : "requested_by / reviewed_by"
    users ||--o{ job_postings : "created_by / reviewed_by"
    job_role_categories ||--o{ job_roles : "contains"
    skill_categories ||--o{ skills : "contains"
    skills ||--o{ skill_level_descriptions : "defines levels 1-5"
    job_roles ||--o{ job_postings : "categorizes"
    job_postings ||--o{ job_posting_skill : "requires"
    skills ||--o{ job_posting_skill : "used_in"
    job_roles ||--o{ job_role_monthly_stats : "aggregates"
    job_roles ||--o{ job_role_skill_monthly_stats : "aggregates"
    skills ||--o{ job_role_skill_monthly_stats : "aggregates"
```

### ภาพรวมความสัมพันธ์ (IDEF1X — Logical / Physical Model)

> หมายเหตุ: แสดงตามหลัก **IDEF1X** โดยใช้เส้นทึบ (`--`) สำหรับความสัมพันธ์แบบ **Identifying** (คีย์นอกเป็นส่วนหนึ่งของคีย์หลักเชิงตรรกะ / Composite Unique Key) และเส้นประ (`..`) สำหรับ **Non-Identifying** (คีย์นอกไม่ได้เป็นส่วนหนึ่งของคีย์หลัก) พร้อมระบุ PK / FK / UK(AK) และ Cardinality

```mermaid
erDiagram
    companies {
        bigint id PK
        varchar name
        varchar slug UK
        varchar tax_id
        text description
        varchar website
        varchar logo_path
        varchar contact_phone
        varchar status
        bigint reviewed_by FK "nullable"
        timestamp reviewed_at
        text rejection_reason
    }

    users {
        bigint id PK
        varchar name
        varchar email UK
        timestamp email_verified_at
        varchar password
        varchar role
        bigint company_id FK "nullable"
        tinyint is_active
    }

    job_role_categories {
        bigint id PK
        varchar name
        varchar slug UK
        int sort_order
    }

    job_roles {
        bigint id PK
        bigint job_role_category_id FK "NOT NULL"
        varchar name UK
        varchar slug UK
        text description
        varchar status
        bigint requested_by FK "nullable"
        bigint reviewed_by FK "nullable"
        timestamp reviewed_at
        text rejection_reason
        timestamp deleted_at
    }

    skill_categories {
        bigint id PK
        varchar name
        varchar slug UK
        int sort_order
    }

    skills {
        bigint id PK
        bigint skill_category_id FK "NOT NULL"
        varchar name UK
        varchar slug UK
        text description
        varchar status
        bigint requested_by FK "nullable"
        bigint reviewed_by FK "nullable"
        timestamp reviewed_at
        text rejection_reason
        timestamp deleted_at
    }

    skill_level_descriptions {
        bigint id PK "surrogate"
        bigint skill_id FK "AK1"
        tinyint level "AK1 (1-5)"
        text description
    }

    job_postings {
        bigint id PK
        bigint company_id FK "NOT NULL"
        bigint job_role_id FK "NOT NULL"
        bigint created_by FK "nullable"
        varchar title
        longtext description
        varchar employment_type
        varchar work_mode
        varchar location
        int salary_min
        int salary_max
        smallint positions
        varchar status
        timestamp submitted_at
        timestamp approved_at
        bigint reviewed_by FK "nullable"
        text rejection_reason
        timestamp closed_at
        timestamp expires_at
        timestamp deleted_at
    }

    job_posting_skill {
        bigint id PK "surrogate"
        bigint job_posting_id FK "AK1"
        bigint skill_id FK "AK1"
        tinyint required_level "1-5"
        tinyint is_required
    }

    job_role_monthly_stats {
        bigint id PK "surrogate"
        bigint job_role_id FK "AK1"
        date period "AK1"
        int posting_count
    }

    job_role_skill_monthly_stats {
        bigint id PK "surrogate"
        bigint job_role_id FK "AK1"
        bigint skill_id FK "AK1"
        date period "AK1"
        int posting_count
        int level_1_count
        int level_2_count
        int level_3_count
        int level_4_count
        int level_5_count
    }

    %% Non-Identifying Relationships (เส้นประ)
    companies |o..o{ users : "company_id (SET NULL)"
    companies ||..o{ job_postings : "company_id (CASCADE)"
    users |o..o{ companies : "reviewed_by (SET NULL)"
    users |o..o{ job_roles : "requested_by / reviewed_by"
    users |o..o{ skills : "requested_by / reviewed_by"
    users |o..o{ job_postings : "created_by / reviewed_by"
    job_role_categories ||..o{ job_roles : "job_role_category_id (RESTRICT)"
    skill_categories ||..o{ skills : "skill_category_id (RESTRICT)"
    job_roles ||..o{ job_postings : "job_role_id (RESTRICT)"

    %% Identifying Relationships (เส้นทึบ — คีย์นอกร่วมสร้าง AK1 / Composite Unique)
    skills ||--o{ skill_level_descriptions : "skill_id (CASCADE)"
    job_postings ||--o{ job_posting_skill : "job_posting_id (CASCADE)"
    skills ||--o{ job_posting_skill : "skill_id (RESTRICT)"
    job_roles ||--o{ job_role_monthly_stats : "job_role_id (CASCADE)"
    job_roles ||--o{ job_role_skill_monthly_stats : "job_role_id (CASCADE)"
    skills ||--o{ job_role_skill_monthly_stats : "skill_id (CASCADE)"
```

**คำอธิบายสัญลักษณ์ IDEF1X ในแผนภาพ**

| สัญลักษณ์ | ความหมายใน IDEF1X |
|---|---|
| `──` (เส้นทึบ) | **Identifying Relationship** — ลูกขึ้นอยู่กับแม่โดยมี FK ร่วมเป็น Composite Unique / Natural Key (`AK1`) |
| `··` (เส้นประ) | **Non-Identifying Relationship** — FK เป็นแอตทริบิวต์ทั่วไปของเอนทิตีลูก (ไม่เป็นส่วนหนึ่งของ PK) |
| `\|\|` | **Mandatory Parent** — FK เป็น `NOT NULL` (ต้องมีฝั่งแม่ 1 แถวเสมอ) |
| `\|o` | **Optional Parent (Z)** — FK เป็น `NULL` ได้ (มีฝั่งแม่ 0 หรือ 1 แถว) |
| `o{` | **Zero or More (●)** — ฝั่งลูกมีได้ 0, 1 หรือหลายแถว |
| `PK` / `FK` / `UK` / `AK1` | Primary Key / Foreign Key / Unique Key / Alternate Key (Composite Unique Key) |

---

## สารบัญตาราง (ทั้งหมด 19 ตาราง)

| # | ชื่อตาราง | กลุ่ม | คำอธิบาย |
|---:|---|---|---|
| 1 | `users` | ผู้ใช้งานและบริษัท | ข้อมูลผู้ใช้งานระบบ |
| 2 | `companies` | ผู้ใช้งานและบริษัท | ข้อมูลบริษัท/ผู้ประกอบการ |
| 3 | `job_role_categories` | ตำแหน่งงาน | หมวดหมู่ตำแหน่งงานมาตรฐาน |
| 4 | `job_roles` | ตำแหน่งงาน | ตำแหน่งงานมาตรฐาน |
| 5 | `skill_categories` | ทักษะ | หมวดหมู่ทักษะมาตรฐาน |
| 6 | `skills` | ทักษะ | ทักษะมาตรฐาน |
| 7 | `skill_level_descriptions` | ทักษะ | คำอธิบายระดับทักษะ (1–5) รายทักษะ |
| 8 | `job_postings` | ประกาศงาน | ประกาศรับสมัครงาน |
| 9 | `job_posting_skill` | ประกาศงาน | ทักษะและระดับที่ต้องการในแต่ละประกาศงาน (Pivot) |
| 10 | `job_role_monthly_stats` | สถิติ | จำนวนประกาศงานต่อตำแหน่งรายเดือน |
| 11 | `job_role_skill_monthly_stats` | สถิติ | สถิติความต้องการทักษะแยกตามระดับ (1–5) รายเดือน |
| 12 | `password_reset_tokens` | ระบบ (Laravel/Sanctum) | โทเค็นสำหรับรีเซ็ตรหัสผ่าน |
| 13 | `sessions` | ระบบ (Laravel/Sanctum) | ข้อมูล Session ผู้ใช้ (`SESSION_DRIVER=database`) |
| 14 | `cache` | ระบบ (Laravel/Sanctum) | ข้อมูล Cache (`CACHE_STORE=database`) |
| 15 | `cache_locks` | ระบบ (Laravel/Sanctum) | Lock สำหรับ Atomic Cache |
| 16 | `jobs` | ระบบ (Laravel/Sanctum) | คิวงานของ Laravel (`QUEUE_CONNECTION=sync`) |
| 17 | `job_batches` | ระบบ (Laravel/Sanctum) | ข้อมูล Batch Queue Jobs |
| 18 | `failed_jobs` | ระบบ (Laravel/Sanctum) | ประวัติ Queue Jobs ที่ล้มเหลว |
| 19 | `personal_access_tokens` | ระบบ (Laravel/Sanctum) | โทเค็นการยืนยันตัวตนของ Laravel Sanctum |

---

## รายละเอียดตาราง

### 1. `users` — ผู้ใช้งานระบบ

อ้างอิง: `0001_01_01_000000_create_users_table.php`, `2026_12_14_150001_create_companies_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสผู้ใช้ |
| `name` | `VARCHAR(255)` | NO | - | - | ชื่อ-นามสกุล |
| `email` | `VARCHAR(255)` | NO | - | UNIQUE | อีเมลสำหรับเข้าสู่ระบบ |
| `email_verified_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่ยืนยันอีเมล |
| `password` | `VARCHAR(255)` | NO | - | - | รหัสผ่าน (hashed) |
| `role` | `VARCHAR(30)` | NO | `'general'` | INDEX | บทบาทผู้ใช้ (Enum: `UserRole`) |
| `company_id` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `companies.id` (`SET NULL`) | บริษัทที่สังกัด (สำหรับ `employer`) |
| `is_active` | `TINYINT(1)` | NO | `1` (`true`) | - | สถานะเปิดใช้งานบัญชี |
| `remember_token` | `VARCHAR(100)` | YES | `NULL` | - | Token สำหรับจดจำการเข้าสู่ระบบ |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

---

### 2. `companies` — ข้อมูลบริษัท/ผู้ประกอบการ

อ้างอิง: `2026_12_14_150001_create_companies_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสบริษัท |
| `name` | `VARCHAR(255)` | NO | - | - | ชื่อบริษัท |
| `slug` | `VARCHAR(255)` | NO | - | UNIQUE | URL slug |
| `tax_id` | `VARCHAR(20)` | YES | `NULL` | INDEX | เลขประจำตัวผู้เสียภาษี |
| `description` | `TEXT` | YES | `NULL` | - | รายละเอียดบริษัท |
| `website` | `VARCHAR(255)` | YES | `NULL` | - | เว็บไซต์บริษัท |
| `logo_path` | `VARCHAR(255)` | YES | `NULL` | - | พาธไฟล์โลโก้บริษัท |
| `contact_phone` | `VARCHAR(30)` | YES | `NULL` | - | เบอร์โทรศัพท์ติดต่อ |
| `status` | `VARCHAR(20)` | NO | `'pending'` | INDEX | สถานะอนุมัติ (Enum: `ApprovalStatus`) |
| `reviewed_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `users.id` (`SET NULL`) | ผู้ดูแลระบบที่พิจารณา |
| `reviewed_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่พิจารณา |
| `rejection_reason` | `TEXT` | YES | `NULL` | - | เหตุผลที่ไม่อนุมัติ |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

---

### 3. `job_role_categories` — หมวดหมู่ตำแหน่งงาน

อ้างอิง: `2026_12_14_150003_create_job_roles_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสหมวดหมู่ตำแหน่งงาน |
| `name` | `VARCHAR(255)` | NO | - | - | ชื่อหมวดหมู่ |
| `slug` | `VARCHAR(255)` | NO | - | UNIQUE | URL slug |
| `sort_order` | `INT UNSIGNED` | NO | `0` | - | ลำดับการแสดงผล |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

---

### 4. `job_roles` — ตำแหน่งงานมาตรฐาน

อ้างอิง: `2026_12_14_150003_create_job_roles_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสตำแหน่งงาน |
| `job_role_category_id` | `BIGINT UNSIGNED` | NO | - | FK → `job_role_categories.id` (`RESTRICT`) | หมวดหมู่ตำแหน่งงาน |
| `name` | `VARCHAR(255)` | NO | - | UNIQUE | ชื่อตำแหน่งงาน |
| `slug` | `VARCHAR(255)` | NO | - | UNIQUE | URL slug |
| `description` | `TEXT` | YES | `NULL` | - | คำอธิบายตำแหน่งงาน |
| `status` | `VARCHAR(20)` | NO | `'pending'` | INDEX | สถานะอนุมัติ (Enum: `ApprovalStatus`) |
| `requested_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `users.id` (`SET NULL`) | ผู้เสนอเพิ่มตำแหน่งงาน |
| `reviewed_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `users.id` (`SET NULL`) | ผู้พิจารณา |
| `reviewed_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่พิจารณา |
| `rejection_reason` | `TEXT` | YES | `NULL` | - | เหตุผลที่ไม่อนุมัติ |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |
| `deleted_at` | `TIMESTAMP` | YES | `NULL` | - | Soft delete |

---

### 5. `skill_categories` — หมวดหมู่ทักษะ

อ้างอิง: `2026_12_14_150002_create_skills_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสหมวดหมู่ทักษะ |
| `name` | `VARCHAR(255)` | NO | - | - | ชื่อหมวดหมู่ |
| `slug` | `VARCHAR(255)` | NO | - | UNIQUE | URL slug |
| `sort_order` | `INT UNSIGNED` | NO | `0` | - | ลำดับการแสดงผล |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

---

### 6. `skills` — ทักษะมาตรฐาน

อ้างอิง: `2026_12_14_150002_create_skills_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสทักษะ |
| `skill_category_id` | `BIGINT UNSIGNED` | NO | - | FK → `skill_categories.id` (`RESTRICT`) | หมวดหมู่ทักษะ |
| `name` | `VARCHAR(255)` | NO | - | UNIQUE | ชื่อทักษะ |
| `slug` | `VARCHAR(255)` | NO | - | UNIQUE | URL slug |
| `description` | `TEXT` | YES | `NULL` | - | คำอธิบายทักษะ |
| `status` | `VARCHAR(20)` | NO | `'pending'` | INDEX | สถานะอนุมัติ (Enum: `ApprovalStatus`) |
| `requested_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `users.id` (`SET NULL`) | ผู้เสนอเพิ่มทักษะ |
| `reviewed_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `users.id` (`SET NULL`) | ผู้พิจารณา |
| `reviewed_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่พิจารณา |
| `rejection_reason` | `TEXT` | YES | `NULL` | - | เหตุผลที่ไม่อนุมัติ |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |
| `deleted_at` | `TIMESTAMP` | YES | `NULL` | - | Soft delete |

---

### 7. `skill_level_descriptions` — คำอธิบายระดับทักษะ (1–5) รายทักษะ

อ้างอิง: `2026_12_14_150002_create_skills_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสแถว |
| `skill_id` | `BIGINT UNSIGNED` | NO | - | FK → `skills.id` (`CASCADE`) | รหัสทักษะ |
| `level` | `TINYINT UNSIGNED` | NO | - | - | ระดับความชำนาญ 1–5 (Enum: `SkillLevel`) |
| `description` | `TEXT` | NO | - | - | เกณฑ์/คำอธิบายระดับความสามารถ |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

**Unique Constraint:** (`skill_id`, `level`)

---

### 8. `job_postings` — ประกาศรับสมัครงาน

อ้างอิง: `2026_12_14_150004_create_job_postings_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสประกาศงาน |
| `company_id` | `BIGINT UNSIGNED` | NO | - | FK → `companies.id` (`CASCADE`) | บริษัทเจ้าของประกาศ |
| `job_role_id` | `BIGINT UNSIGNED` | NO | - | FK → `job_roles.id` (`RESTRICT`) | ตำแหน่งงานมาตรฐาน |
| `created_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `users.id` (`SET NULL`) | ผู้สร้างประกาศ |
| `title` | `VARCHAR(255)` | NO | - | - | หัวข้อประกาศงาน |
| `description` | `LONGTEXT` | NO | - | - | รายละเอียดงานและคุณสมบัติ |
| `employment_type` | `VARCHAR(30)` | NO | `'full_time'` | INDEX | ประเภทการจ้าง (Enum: `EmploymentType`) |
| `work_mode` | `VARCHAR(20)` | NO | `'onsite'` | INDEX | รูปแบบการทำงาน (Enum: `WorkMode`) |
| `location` | `VARCHAR(255)` | YES | `NULL` | - | สถานที่ปฏิบัติงาน |
| `salary_min` | `INT UNSIGNED` | YES | `NULL` | - | เงินเดือนขั้นต่ำ |
| `salary_max` | `INT UNSIGNED` | YES | `NULL` | - | เงินเดือนสูงสุด |
| `positions` | `SMALLINT UNSIGNED` | NO | `1` | - | จำนวนอัตราที่เปิดรับ |
| `status` | `VARCHAR(20)` | NO | `'draft'` | INDEX | สถานะประกาศ (Enum: `JobPostingStatus`) |
| `submitted_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่ส่งตรวจสอบ |
| `approved_at` | `TIMESTAMP` | YES | `NULL` | INDEX | วันเวลาที่อนุมัติ (ใช้จัดช่วงเดือนในสถิติ) |
| `reviewed_by` | `BIGINT UNSIGNED` | YES | `NULL` | FK → `users.id` (`SET NULL`) | ผู้พิจารณาประกาศ |
| `rejection_reason` | `TEXT` | YES | `NULL` | - | เหตุผลที่ไม่อนุมัติ |
| `closed_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่ปิดรับสมัคร |
| `expires_at` | `TIMESTAMP` | YES | `NULL` | - | วันหมดอายุของประกาศ |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |
| `deleted_at` | `TIMESTAMP` | YES | `NULL` | - | Soft delete |

**Composite Index:** `jp_role_status_approved_idx` on (`job_role_id`, `status`, `approved_at`)

---

### 9. `job_posting_skill` — ทักษะที่ต้องการในแต่ละประกาศงาน (Pivot)

อ้างอิง: `2026_12_14_150004_create_job_postings_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสแถว |
| `job_posting_id` | `BIGINT UNSIGNED` | NO | - | FK → `job_postings.id` (`CASCADE`) | รหัสประกาศงาน |
| `skill_id` | `BIGINT UNSIGNED` | NO | - | FK → `skills.id` (`RESTRICT`) | รหัสทักษะ |
| `required_level` | `TINYINT UNSIGNED` | NO | - | - | ระดับความชำนาญที่ต้องการ 1–5 (Enum: `SkillLevel`) |
| `is_required` | `TINYINT(1)` | NO | `1` (`true`) | - | `true` = จำเป็นต้องมี, `false` = พิจารณาเป็นพิเศษ |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

**Indexes / Constraints:**
- `UNIQUE` (`job_posting_id`, `skill_id`)
- `INDEX` (`skill_id`, `required_level`)

---

### 10. `job_role_monthly_stats` — จำนวนประกาศงานต่อตำแหน่งรายเดือน

อ้างอิง: `2026_12_14_150005_create_job_role_stats_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสแถว |
| `job_role_id` | `BIGINT UNSIGNED` | NO | - | FK → `job_roles.id` (`CASCADE`) | รหัสตำแหน่งงาน |
| `period` | `DATE` | NO | - | INDEX | เดือนอ้างอิง (วันที่ 1 ของเดือน) |
| `posting_count` | `INT UNSIGNED` | NO | `0` | - | จำนวนประกาศงานที่อนุมัติแล้วในเดือนนั้น |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

**Unique Constraint:** `jr_monthly_stats_unique` on (`job_role_id`, `period`)

---

### 11. `job_role_skill_monthly_stats` — สถิติความต้องการทักษะแยกตามระดับ (1–5) รายเดือน

อ้างอิง: `2026_12_14_150005_create_job_role_stats_tables.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสแถว |
| `job_role_id` | `BIGINT UNSIGNED` | NO | - | FK → `job_roles.id` (`CASCADE`) | รหัสตำแหน่งงาน |
| `skill_id` | `BIGINT UNSIGNED` | NO | - | FK → `skills.id` (`CASCADE`) | รหัสทักษะ |
| `period` | `DATE` | NO | - | - | เดือนอ้างอิง (วันที่ 1 ของเดือน) |
| `posting_count` | `INT UNSIGNED` | NO | `0` | - | จำนวนประกาศที่ระบุทักษะนี้ |
| `level_1_count` | `INT UNSIGNED` | NO | `0` | - | จำนวนประกาศที่ต้องการระดับ 1 |
| `level_2_count` | `INT UNSIGNED` | NO | `0` | - | จำนวนประกาศที่ต้องการระดับ 2 |
| `level_3_count` | `INT UNSIGNED` | NO | `0` | - | จำนวนประกาศที่ต้องการระดับ 3 |
| `level_4_count` | `INT UNSIGNED` | NO | `0` | - | จำนวนประกาศที่ต้องการระดับ 4 |
| `level_5_count` | `INT UNSIGNED` | NO | `0` | - | จำนวนประกาศที่ต้องการระดับ 5 |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

**Indexes / Constraints:**
- `UNIQUE` `jr_skill_monthly_stats_unique` on (`job_role_id`, `skill_id`, `period`)
- `INDEX` `jr_skill_monthly_role_period_idx` on (`job_role_id`, `period`)

---

### 12. `password_reset_tokens` — โทเค็นรีเซ็ตรหัสผ่าน

อ้างอิง: `0001_01_01_000000_create_users_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `email` | `VARCHAR(255)` | NO | - | PK | อีเมลผู้ใช้ |
| `token` | `VARCHAR(255)` | NO | - | - | โทเค็นรีเซ็ตรหัสผ่าน |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |

---

### 13. `sessions` — ข้อมูล Session ผู้ใช้

อ้างอิง: `0001_01_01_000000_create_users_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `VARCHAR(255)` | NO | - | PK | Session ID |
| `user_id` | `BIGINT UNSIGNED` | YES | `NULL` | INDEX | รหัสผู้ใช้ (ถ้าล็อกอินแล้ว) |
| `ip_address` | `VARCHAR(45)` | YES | `NULL` | - | IP Address (รองรับ IPv4/IPv6) |
| `user_agent` | `TEXT` | YES | `NULL` | - | ข้อมูลเบราว์เซอร์/อุปกรณ์ |
| `payload` | `LONGTEXT` | NO | - | - | ข้อมูล Session (serialized) |
| `last_activity` | `INT` | NO | - | INDEX | Unix timestamp ของการใช้งานล่าสุด |

---

### 14. `cache` — ข้อมูล Cache

อ้างอิง: `0001_01_01_000001_create_cache_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `key` | `VARCHAR(255)` | NO | - | PK | Cache key |
| `value` | `MEDIUMTEXT` | NO | - | - | ค่าที่เก็บใน cache |
| `expiration` | `BIGINT` | NO | - | INDEX | Unix timestamp วันหมดอายุ |

---

### 15. `cache_locks` — Lock สำหรับ Atomic Cache

อ้างอิง: `0001_01_01_000001_create_cache_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `key` | `VARCHAR(255)` | NO | - | PK | Lock key |
| `owner` | `VARCHAR(255)` | NO | - | - | ผู้ถือ lock |
| `expiration` | `BIGINT` | NO | - | INDEX | Unix timestamp วันหมดอายุ lock |

---

### 16. `jobs` — คิวงาน (Laravel Queue)

อ้างอิง: `0001_01_01_000002_create_jobs_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสงานในคิว |
| `queue` | `VARCHAR(255)` | NO | - | INDEX | ชื่อคิว |
| `payload` | `LONGTEXT` | NO | - | - | ข้อมูลงาน (JSON) |
| `attempts` | `SMALLINT UNSIGNED` | NO | - | - | จำนวนครั้งที่พยายามรัน |
| `reserved_at` | `INT UNSIGNED` | YES | `NULL` | - | Unix timestamp ที่ถูกจองไปรัน |
| `available_at` | `INT UNSIGNED` | NO | - | - | Unix timestamp ที่เริ่มรันได้ |
| `created_at` | `INT UNSIGNED` | NO | - | - | Unix timestamp ที่สร้าง |

---

### 17. `job_batches` — ข้อมูล Batch Queue Jobs

อ้างอิง: `0001_01_01_000002_create_jobs_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `VARCHAR(255)` | NO | - | PK | รหัส batch |
| `name` | `VARCHAR(255)` | NO | - | - | ชื่อ batch |
| `total_jobs` | `INT` | NO | - | - | จำนวนงานทั้งหมด |
| `pending_jobs` | `INT` | NO | - | - | จำนวนงานที่รออยู่ |
| `failed_jobs` | `INT` | NO | - | - | จำนวนงานที่ล้มเหลว |
| `failed_job_ids` | `LONGTEXT` | NO | - | - | รายการ ID งานที่ล้มเหลว |
| `options` | `MEDIUMTEXT` | YES | `NULL` | - | ตัวเลือกเพิ่มเติม (serialized) |
| `cancelled_at` | `INT` | YES | `NULL` | - | Unix timestamp ที่ถูกยกเลิก |
| `created_at` | `INT` | NO | - | - | Unix timestamp ที่สร้าง |
| `finished_at` | `INT` | YES | `NULL` | - | Unix timestamp ที่เสร็จสิ้น |

---

### 18. `failed_jobs` — ประวัติ Queue Jobs ที่ล้มเหลว

อ้างอิง: `0001_01_01_000002_create_jobs_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสแถว |
| `uuid` | `VARCHAR(255)` | NO | - | UNIQUE | UUID ของงาน |
| `connection` | `VARCHAR(255)` | NO | - | - | ชื่อ connection |
| `queue` | `VARCHAR(255)` | NO | - | - | ชื่อคิว |
| `payload` | `LONGTEXT` | NO | - | - | ข้อมูลงาน |
| `exception` | `LONGTEXT` | NO | - | - | ข้อความ error / stack trace |
| `failed_at` | `TIMESTAMP` | NO | `CURRENT_TIMESTAMP` | - | วันเวลาที่ล้มเหลว |

**Composite Index:** (`connection`, `queue`, `failed_at`)

---

### 19. `personal_access_tokens` — โทเค็น Laravel Sanctum

อ้างอิง: `2026_12_14_140550_create_personal_access_tokens_table.php`

| Column | Type | Null | Default | Key / Constraint | คำอธิบาย |
|---|---|---|---|---|---|
| `id` | `BIGINT UNSIGNED` | NO | AI | PK | รหัสโทเค็น |
| `tokenable_type` | `VARCHAR(255)` | NO | - | - | ชื่อ Model เจ้าของโทเค็น (polymorphic) |
| `tokenable_id` | `BIGINT UNSIGNED` | NO | - | - | รหัส Model เจ้าของโทเค็น (polymorphic) |
| `name` | `TEXT` | NO | - | - | ชื่อโทเค็น |
| `token` | `VARCHAR(64)` | NO | - | UNIQUE | ค่าโทเค็น (hashed) |
| `abilities` | `TEXT` | YES | `NULL` | - | สิทธิ์การใช้งานของโทเค็น (JSON) |
| `last_used_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่ใช้งานล่าสุด |
| `expires_at` | `TIMESTAMP` | YES | `NULL` | INDEX | วันเวลาที่หมดอายุ |
| `created_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่สร้าง |
| `updated_at` | `TIMESTAMP` | YES | `NULL` | - | วันเวลาที่แก้ไขล่าสุด |

**Composite Index:** (`tokenable_type`, `tokenable_id`)

---

## รายการ Enum ทั้งหมด (`app/Enums/`)

### `UserRole` (`app/Enums/UserRole.php`)
| Value | Label (ไทย) |
|---|---|
| `admin` | ผู้ดูแลระบบ |
| `employer` | ผู้ประกอบการ |
| `program_chair` | ประธานหลักสูตร |
| `instructor` | อาจารย์ผู้สอน |
| `student` | นักศึกษา |
| `general` | ผู้ใช้งานทั่วไป |

### `ApprovalStatus` (`app/Enums/ApprovalStatus.php`)
| Value | Label (ไทย) |
|---|---|
| `pending` | รอตรวจสอบ |
| `approved` | อนุมัติแล้ว |
| `rejected` | ไม่อนุมัติ |

### `JobPostingStatus` (`app/Enums/JobPostingStatus.php`)
| Value | Label (ไทย) | นับเข้าสถิติ (`countsTowardStats`) |
|---|---|---|
| `draft` | ฉบับร่าง | No |
| `pending` | รอตรวจสอบ | No |
| `approved` | เผยแพร่แล้ว | Yes |
| `rejected` | ไม่อนุมัติ | No |
| `closed` | ปิดรับสมัคร | Yes |

### `EmploymentType` (`app/Enums/EmploymentType.php`)
| Value | Label (ไทย) |
|---|---|
| `full_time` | งานประจำ (Full-time) |
| `part_time` | พาร์ทไทม์ (Part-time) |
| `contract` | สัญญาจ้าง (Contract) |
| `internship` | ฝึกงาน (Internship) |
| `cooperative` | สหกิจศึกษา (Co-op) |

### `WorkMode` (`app/Enums/WorkMode.php`)
| Value | Label (ไทย) |
|---|---|
| `onsite` | ทำงานที่สำนักงาน (On-site) |
| `hybrid` | ไฮบริด (Hybrid) |
| `remote` | ทำงานทางไกล (Remote) |

### `SkillLevel` (`app/Enums/SkillLevel.php`)
| Value | Label (ไทย) | Short Label |
|---:|---|---|
| `1` | ระดับ 1: พื้นฐานความรู้ (Awareness) | พื้นฐานความรู้ |
| `2` | ระดับ 2: ปฏิบัติงานเบื้องต้น (Basic) | ปฏิบัติงานเบื้องต้น |
| `3` | ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate) | ปฏิบัติงานได้ด้วยตนเอง |
| `4` | ระดับ 4: ชำนาญการ (Advanced) | ชำนาญการ |
| `5` | ระดับ 5: เชี่ยวชาญพิเศษ (Expert) | เชี่ยวชาญพิเศษ |
