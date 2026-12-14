# สถาปัตยกรรมระบบ IT-Job-Path (Architecture Guide)

## 1. ภาพรวมของระบบ (System Overview)

**IT-Job-Path** เป็นแพลตฟอร์มรวบรวมประกาศงานและวิเคราะห์ทักษะที่ตลาดแรงงานต้องการสำหรับมหาวิทยาลัยเดียว (รองรับหลากหลายสาขาวิชาและหลากหลายสายอาชีพ ไม่จำกัดเฉพาะสาย IT) โดยมีเป้าหมายหลักคือ:

1. **ผู้ประกอบการ (Employer)** ประชาสัมพันธ์ตำแหน่งงานพร้อมระบุ **ทักษะ (Skill)** และ **ระดับความเชี่ยวชาญ (Level 1–5)** จากฐานข้อมูลกลาง (หากไม่มีในระบบสามารถส่งคำขอเพิ่มใหม่เพื่อให้ Admin ตรวจสอบก่อน เพื่อป้องกันชื่อซ้ำซ้อน)
2. **ระบบวิเคราะห์ข้อมูล (Skill Analytics)** สรุปความต้องการของตลาดแรงงานต่อแต่ละ **กลุ่มตำแหน่งงาน (Job Role)** ว่าผู้ประกอบการส่วนใหญ่ต้องการทักษะใด กี่เปอร์เซ็นต์ และระดับความเชี่ยวชาญค่ามัธยฐาน (Median Level) อยู่ที่ระดับใด
3. **นักศึกษาและบุคคลทั่วไป (Public / Student)** ใช้ข้อมูลสรุปของแต่ละตำแหน่งงานเป็นแนวทางในการพัฒนาตนเอง และค้นหาประกาศงานที่เปิดรับสมัคร
4. *(Phase 2)* เชื่อมโยงรายวิชาและหลักสูตรของมหาวิทยาลัยเข้ากับทักษะและระดับที่ได้รับ พร้อมสร้าง Skill Profile (แยกแสดง `Course-Verified` กับ `Self-Declared`) และวิเคราะห์ช่องว่างทักษะ (Gap Analysis)

---

## 2. แนวคิดสถาปัตยกรรม: API-First บน Laravel Monolith

เพื่อแบ่งขอบเขตงานระหว่างทีม **Backend (2–3 คน)** และ **Frontend (2–3 คน)** ให้ชัดเจนที่สุดโดยไม่เกิด Git conflict ในไฟล์เดียวกัน ระบบจึงตัด Livewire ออกและใช้สถาปัตยกรรม **API-First**:

- **Backend (`app/`, `database/`, `routes/api.php`)**: พัฒนา RESTful JSON API ภายใต้ `/api/v1/*` ยืนยันตัวตนด้วย **Laravel Sanctum (SPA Cookie Authentication)**
- **Frontend (`resources/views/`, `resources/js/`, `resources/css/`, `routes/web.php`)**: ใช้ **Blade เป็นเพียงโครง HTML (Shell) และ UI Component พื้นฐาน (`<x-ui.*>`)** แล้วใช้ **Alpine.js + Fetch Wrapper (`client.js`)** ดึงและส่งข้อมูลผ่าน `/api/v1/*` ทั้งหมด ตกแต่งด้วย **Tailwind CSS v4** (ไม่ผูกกับ UI Library สำเร็จรูป เพื่อให้ทีมควบคุมดีไซน์ได้ 100%)

```mermaid
flowchart LR
  subgraph Browser["Browser (FE Ownership)"]
    Shell["Blade Shell + <x-ui.*>"] --> Alpine["Alpine.js Components & Stores"]
    Alpine --> Client["resources/js/api/client.js"]
    Client -. "VITE_USE_MOCKS=true" .-> Mocks["resources/js/mocks/*.json"]
  end

  Client -->|"JSON /api/v1/*"| ApiRoutes["routes/api.php"]
  WebRoutes["routes/web.php (Route::view)"] --> Shell

  subgraph Backend["Laravel 13 (BE Ownership)"]
    ApiRoutes --> Middleware["Sanctum Stateful + EnsureRole"]
    Middleware --> Controller["Api/V1 Controller (Thin)"]
    Controller --> Request["FormRequest (Validate)"]
    Controller --> Policy["Policy (Authorize)"]
    Controller --> Action["Action Class (Use Case)"]
    Action --> Model["Eloquent Models"]
    Action --> Stats["RecalculateJobRoleStats (defer)"]
    Controller --> Resource["API Resource / ApiResponse"]
  end

  Model --> MySQL[("MySQL 8.0")]
```

### ตารางแบ่งขอบเขตความเป็นเจ้าของไฟล์ (Ownership Matrix)

| ทีม | โฟลเดอร์และไฟล์ที่รับผิดชอบ | หมายเหตุ |
|---|---|---|
| **Backend (BE)** | `app/**`, `bootstrap/**`, `config/**`, `database/**`, `routes/api.php`, `tests/**`, `composer.json`, `pint.json` | ห้ามแก้ไขไฟล์ใน `resources/views` หรือ `resources/js` โดยไม่ตกลงกับ FE |
| **Frontend (FE)** | `resources/views/**`, `resources/js/**`, `resources/css/**`, `routes/web.php`, `public/images/**`, `package.json`, `vite.config.js` | `routes/web.php` ใช้เฉพาะ `Route::view()` คู่กับ middleware `auth` / `role:*` ห้ามใส่ business logic |
| **ร่วมกัน** | `docs/api/*.md` | สัญญา Request/Response ที่ตกลงกันในที่ประชุมก่อนลงมือทำ |

---

## 3. Request Lifecycle ฝั่ง Backend

ทุก API Endpoint ต้องไหลตามลำดับชั้นเดียวเพื่อให้ดูแลรักษาง่ายและสามารถต่อยอด (เช่น เพิ่ม SSO หรือ Mobile App ในอนาคต) ได้โดยไม่ต้องรื้อ Business Logic:

1. **Route (`routes/api.php`)**: จัดกลุ่มตามเวอร์ชันและบทบาท (`/api/v1/public/*`, `/api/v1/auth/*`, `/api/v1/employer/*`, `/api/v1/admin/*`) พร้อม Middleware `auth:sanctum` และ `role:<role>`
2. **FormRequest (`app/Http/Requests/Api/V1/...`)**: ตรวจสอบความถูกต้องของ Input ทั้งหมดและคืนข้อความภาษาไทยที่เข้าใจง่าย
3. **Policy (`app/Policies/...`)**: ตรวจสอบสิทธิ์ระดับข้อมูล (เช่น ผู้ประกอบการแก้ไขได้เฉพาะประกาศงานของบริษัทตนเอง และบริษัทต้องมีสถานะ `approved` ก่อนส่งประกาศ)
4. **Controller (`app/Http/Controllers/Api/V1/...`)**: **ต้องบาง (Thin Controller)** มีหน้าที่เพียงรับ Request, เรียก Policy, ส่งต่อให้ Action และแปลงผลลัพธ์ผ่าน API Resource + `ApiResponse`
5. **Action (`app/Actions/<Domain>/<VerbNoun>.php`)**: 1 คลาส = 1 Use Case (เช่น `ApproveJobPosting`, `RegisterEmployer`, `RecalculateJobRoleStats`) จัดการ Database Transaction และ Side Effects ทั้งหมด
6. **API Resource (`app/Http/Resources/V1/...`)**: แปลง Eloquent Model เป็น JSON ตามสัญญาใน `docs/api/` ไม่ส่ง Model ออกตรงๆ เพื่อป้องกันข้อมูลรั่วไหลและการเปลี่ยนชื่อคอลัมน์กระทบ FE

---

## 4. การออกแบบรองรับข้อจำกัดของ Shared Hosting (FTP-Only / No SSH / No Cron)

เนื่องจากสภาพแวดล้อม Production ปลายทางอาจเป็น **Shared Hosting ที่อัปโหลดผ่าน FTP เท่านั้น ไม่มี SSH, ไม่มี Redis, ไม่มี Node.js และไม่พึ่งพา Cron Job** ระบบจึงออกแบบไว้ดังนี้:

1. **ใช้ Database Driver ทั้งหมด**
   - `SESSION_DRIVER=database` (ตาราง `sessions`)
   - `CACHE_STORE=database` (ตาราง `cache`)
   - `QUEUE_CONNECTION=sync` (ส่งอีเมลหรือประมวลผลทันที ไม่ต้องรัน `queue:work` ค้างไว้)
2. **Apache `.htaccess` พร้อมใช้งาน**
   - สภาพแวดล้อม Dev บน Docker ใช้ `php:8.4-apache` ที่มี `mod_rewrite` และ `DocumentRoot` ชี้ไปที่ `public/` เหมือน Shared Hosting
   - กรณี Shared Hosting บังคับใช้โฟลเดอร์ `public_html` สามารถแยกเฉพาะเนื้อหาใน `public/` ไปไว้ใน `public_html/` และวางโค้ดส่วนที่เหลือไว้นอก `public_html/` แล้วปรับ path ใน `index.php` 2 บรรทัด (ดูหัวข้อที่ 7)
3. **การคำนวณสถิติโดยไม่ใช้ Cron Job**
   - แทนที่จะรัน Nightly Batch Job ระบบจะเรียก `RecalculateJobRoleStats` **เฉพาะ `job_role_id` ที่ได้รับผลกระทบ** ทันทีเมื่อประกาศงานถูกอนุมัติ ปิด ยกเลิก หรือลบ โดยรันผ่าน `defer()` ของ Laravel (ทำงานหลังส่ง HTTP Response ให้ผู้ใช้แล้ว จึงไม่ทำให้หน้าจอหน่วง)
   - มี Endpoint `POST /api/v1/admin/stats/recalculate` สำหรับปุ่ม **"คำนวณสถิติใหม่ทั้งหมด"** ในหน้า Admin กรณีต้องการรีเซ็ตหรือหลังนำเข้าข้อมูลผ่าน SQL

---

## 5. โครงสร้างฐานข้อมูล (Phase 1 Schema) และอัลกอริทึมสถิติ

### 5.1 ER Diagram (Phase 1)

```mermaid
erDiagram
  companies ||--o{ users : "company_id"
  companies ||--o{ job_postings : "posts"
  skill_categories ||--o{ skills : "groups"
  skills ||--|{ skill_level_descriptions : "levels 1..5"
  job_role_categories ||--o{ job_roles : "groups"
  job_roles ||--o{ job_postings : "classified_as"
  job_postings ||--|{ job_posting_skill : "requires"
  skills ||--o{ job_posting_skill : "referenced_in"
  job_roles ||--o{ job_role_monthly_stats : "monthly_totals"
  job_roles ||--o{ job_role_skill_monthly_stats : "monthly_skill_buckets"
  skills ||--o{ job_role_skill_monthly_stats : "monthly_skill_buckets"
```

### 5.2 สเกลระดับทักษะกลาง (Unified Skill Level 1–5)

ทั้งระบบใช้สเกลระดับทักษะ `1` ถึง `5` ร่วมกันทั้งหมด เพื่อให้เปรียบเทียบความต้องการของผู้ประกอบการกับผลลัพธ์ของรายวิชา (ใน Phase 2) ได้โดยตรง:

| ระดับ | ชื่อมาตรฐาน | ความหมายโดยรวม |
|---|---|---|
| `1` | พื้นฐานความรู้ (Awareness) | รู้จักแนวคิดและคำศัพท์พื้นฐาน เข้าใจหลักการเบื้องต้น |
| `2` | ปฏิบัติงานเบื้องต้น (Basic) | นำไปใช้งานพื้นฐานได้ภายใต้คำแนะนำหรือตัวอย่าง |
| `3` | ปฏิบัติงานได้ด้วยตนเอง (Intermediate) | ทำงานจริงได้ด้วยตนเอง แก้ปัญหาทั่วไปในงานประจำได้ |
| `4` | ชำนาญการ (Advanced) | ออกแบบวางโครงสร้าง แก้ปัญหาซับซ้อน และให้คำแนะนำผู้อื่นได้ |
| `5` | เชี่ยวชาญพิเศษ (Expert) | กำหนดมาตรฐาน/สถาปัตยกรรมระดับองค์กร หรือวิจัยพัฒนาเชิงลึกได้ |

ตาราง `skill_level_descriptions` ช่วยให้แต่ละทักษะอธิบายความหมายเฉพาะของระดับ 1–5 เพิ่มเติมได้ (เช่น Level 3 ของ SQL ต่างจาก Level 3 ของการบัญชี)

### 5.3 การเก็บสถิติแบบ Monthly Buckets (รองรับตัวกรองเวลาโดยไม่ต้องมี Cron)

- **เกณฑ์การนับประกาศงาน:** นับทุกประกาศงานที่ **เคยได้รับการอนุมัติ** (`status IN ('approved', 'closed')` และ `approved_at IS NOT NULL` และยังไม่ถูกลบ) โดยจัดลงถังรายเดือน (`period` = วันที่ 1 ของเดือนจาก `approved_at` เช่น `2026-12-01`)
- **`job_role_monthly_stats`**: เก็บ `posting_count` (จำนวนประกาศทั้งหมดของ `job_role_id` ในเดือนนั้น)
- **`job_role_skill_monthly_stats`**: เก็บ `posting_count` ของแต่ละ `skill_id` ในเดือนนั้น พร้อม Histogram จำนวนประกาศในแต่ละระดับ (`level_1_count` ถึง `level_5_count`)
- **เมื่อผู้ใช้เลือกช่วงเวลา** (`6m` = ย้อนหลัง 6 เดือน, `1y` = ย้อนหลัง 12 เดือน, `all` = ทั้งหมด):
  1. `total_postings = SUM(job_role_monthly_stats.posting_count)` ในช่วง `period >= start_period`
  2. สำหรับแต่ละสกิล: รวม `skill_postings = SUM(posting_count)` และ `c1..c5 = SUM(level_1_count)..SUM(level_5_count)`
  3. **เปอร์เซ็นต์ความต้องการ:** `demand_percent = ROUND(skill_postings / total_postings * 100, 1)`
  4. **ค่ามัธยฐานของระดับที่ต้องการ (`median_level`):** คำนวณจากผลรวมสะสมของ Histogram `c1..c5` ณ ตำแหน่งกึ่งกลาง `(skill_postings + 1) / 2` ทำได้ทันทีใน PHP/SQL โดยไม่ต้องสแกนตารางประกาศงานจริงและไม่ต้องพึ่งพา Percentile Function เฉพาะของ Database

---

## 6. แนวทางต่อยอดสู่ Phase 2 (Roadmap Schema)

ตารางด้านล่าง **ยังไม่สร้างใน Phase 1** แต่ได้เตรียม Enum `UserRole` (`program_chair`, `instructor`, `student`, `general`) และสเกล `SkillLevel` (1–5) รองรับไว้แล้ว:

- `faculties` / `departments` / `curricula`: ข้อมูลคณะ สาขา และหลักสูตร โดยมีประธานหลักสูตร (`program_chair`) เป็นผู้ดูแล
- `courses` และ `curriculum_course`: รายวิชา หมวดวิชาบังคับ/เลือก ชั้นปี/ภาคการศึกษา
- `course_skill`: การจับคู่รายวิชา → `skill_id` + `achieved_level` (1–5) + `max_level` (1–5) พร้อมสถานะการอนุมัติโดยประธานหลักสูตร (`pending` / `approved` / `rejected`)
- `student_passed_courses`: รายวิชาที่นักศึกษาติ๊กว่าเรียนผ่านแล้ว → คำนวณเป็น **Verified Skill Profile** (ใช้ค่าสูงสุดจากวิชาที่เรียนผ่าน)
- `student_self_skills`: ทักษะที่นักศึกษาระบุเองจากประสบการณ์ภายนอก → แสดงป้ายกำกับแยกชัดเจนระหว่าง **`Course-Verified`** และ **`Self-Declared`**
- `resumes` & `job_applications`: ระบบสร้างเรซูเม่และสมัครงานในระยะถัดไป

---

## 7. ขั้นตอนการเตรียมไฟล์ Deploy ขึ้น Shared Hosting ผ่าน FTP

เนื่องจากบน Shared Hosting รัน `composer`, `npm` และ `php artisan migrate` ผ่าน SSH ไม่ได้ ขั้นตอนมาตรฐานในการ Release จาก branch `main` คือ:

1. **เตรียมฐานข้อมูล (SQL Import)**
   - ครั้งแรก: ส่งออก Schema และข้อมูลเริ่มต้นจาก Docker MySQL (`mysqldump --no-tablespaces -u itjobpath -p it_job_path > build/schema_init.sql`) แล้วนำไป Import ผ่าน phpMyAdmin ของ Hosting
   - ครั้งถัดไปที่มี Migration ใหม่: รัน `docker compose exec app php artisan migrate --pretend` เพื่อตรวจดูคำสั่ง SQL (หรือสร้างไฟล์ SQL delta ประจำ Release) แล้วรันใน phpMyAdmin ของ Hosting พร้อมเพิ่มแถวในตาราง `migrations`
2. **Build Assets และ Dependencies บนเครื่อง/สภาพแวดล้อม Build**
   - `npm ci && npm run build` เพื่อสร้างไฟล์ที่คอมไพล์แล้วใน `public/build/`
   - `composer install --no-dev --optimize-autoloader` (โดยใช้ PHP เวอร์ชันเดียวกับ Hosting)
3. **ตั้งค่าและอัปโหลดผ่าน FTP/FTPS**
   - อัปโหลดโค้ดทั้งหมด (รวม `vendor/` และ `public/build/` แต่ **ไม่รวม** `node_modules/`, `.git/`, `tests/`, `docker/`, `.env` ของเครื่อง Dev)
   - ตั้งค่า `.env` บน Server (`APP_ENV=production`, `APP_DEBUG=false`, ข้อมูล MySQL ของ Hosting, `SANCTUM_STATEFUL_DOMAINS=<โดเมนจริง>`)
   - ตรวจสิทธิ์โฟลเดอร์ `storage/` และ `bootstrap/cache/` ให้เขียนได้ (`755` หรือ `775`)
