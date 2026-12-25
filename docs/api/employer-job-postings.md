# Employer Job Postings (การจัดการประกาศรับสมัครงานของผู้ประกอบการ — เผยแพร่ทันที & พิมพ์ตำแหน่ง/ทักษะใหม่ได้)

> สถานะสัญญา: `Agreed`

เอกสารนี้กำหนดสัญญากลางระหว่างทีม **Backend (BE)** และ **Frontend (FE)** สำหรับระบบดูรายการ เพิ่ม แก้ไข เผยแพร่ ปิดรับสมัคร และลบประกาศรับสมัครงานของผู้ประกอบการภายใต้ `/api/v1/employer/job-postings` ตามมาตรฐานใน [`README.md`](./README.md)

---

## ข้อตกลงพฤติกรรมระบบร่วมกัน (BE & FE Flow Agreement)

1. **การยืนยันตัวตนและสิทธิ์การเข้าถึง:**
   - ทุก Endpoint อยู่ภายใต้ Middleware `auth:sanctum` และ `role:employer`
   - ทุก Endpoint ที่เปลี่ยนแปลงข้อมูล (`POST`, `PUT`, `DELETE`) ต้องติด Middleware `RequireSpaSession` และส่ง CSRF Header (`X-XSRF-TOKEN`) ผ่าน `resources/js/api/client.js`
   - **การป้องกันข้ามบริษัท (Company Scoping):** ค้นหาประกาศงานด้วยเงื่อนไข `where('company_id', $user->company_id)` เสมอ หากไม่พบหรือเป็นประกาศของบริษัทอื่นให้ตอบ **`404 NOT_FOUND`**
2. **สิทธิ์ตามสถานะบริษัท (`company.status` — Post-Moderation):**
   - `approved` (สถานะเริ่มต้นทันทีเมื่อสมัครสมาชิก): ใช้งานได้ทุกคำสั่ง (`save_draft`, `submit`, `close`, `delete`)
   - `rejected` (บริษัทถูก Admin ระงับการใช้งานย้อนหลัง): ดูรายการ/รายละเอียดเดิม และลบประกาศได้เท่านั้น ห้ามสร้าง แก้ไข หรือเปลี่ยนสถานะใดๆ (**`403 FORBIDDEN`**)
3. **เผยแพร่ทันทีโดยไม่มีคิวรออนุมัติ (`pending` ถูกยกเลิกสำหรับประกาศงาน):**
   - เมื่อส่ง `action = "submit"` หรือเรียก `POST /{id}/submit` ประกาศงานจะเปลี่ยนสถานะเป็น **`approved` (เผยแพร่บน Job Board ทันที)** พร้อมตั้ง `approved_at = now()`
   - ยกเลิก Endpoint `POST /{id}/withdraw` เนื่องจากไม่มีสถานะ `pending` ค้างรอตรวจอีกต่อไป (หากผู้ประกอบการต้องการซ่อนประกาศชั่วคราวเพื่อแก้ไข สามารถกดบันทึกเป็น `save_draft` ในหน้าแก้ไขได้)
4. **การพิมพ์ชื่อตำแหน่งงานและทักษะแบบ Combobox (เลือกจากรายการที่มี หรือพิมพ์คำใหม่ได้ทันที):**
   - **ตำแหน่งงาน:** ส่งอย่างใดอย่างหนึ่งระหว่าง `job_role_id` (เมื่อคลิกเลือกจากตัวเลือกแนะนำ ทั้งชื่อกลางและคำพ้อง) **หรือ** `job_role_name` (เมื่อพิมพ์คำใหม่แล้วกดยืนยัน)
   - **ทักษะ (`skills.*`):** แต่ละรายการส่งอย่างใดอย่างหนึ่งระหว่าง `skill_id` **หรือ** `skill_name`
   - **ขั้นตอนการจับคู่คำที่พิมพ์ (`job_role_name` / `skill_name`) ฝั่ง BE:**
     1. `trim()` ข้อความและค้นหาแบบไม่สนตัวพิมพ์เล็ก-ใหญ่ (`LOWER(name)`) รวมแถวที่ถูก Soft Delete (`withTrashed()`)
     2. หากตรงกับรายการที่ `status = rejected` หรือถูก Soft Delete → ตอบ **`422 VALIDATION_ERROR`** (`"คำว่า '...' ไม่อนุญาตให้ใช้งานหรือถูกปิดใช้งานแล้ว กรุณาระบุคำอื่น"`)
     3. หากตรงกับรายการที่ `status = approved` (ไม่ว่าจะเป็นรายการกลางหรือคำพ้อง) → ผูกเข้ากับ `id` นั้นทันทีและเก็บตัวอักษรตามที่ผู้ประกอบการพิมพ์ไว้ใน `raw_job_role_name` / `raw_skill_name` (**นับเข้าสถิติได้ทันทีโดยไม่เข้าคิว Admin ซ้ำ**)
     4. หากตรงกับรายการที่ `status = pending` (มีผู้ประกอบการรายอื่นพิมพ์คำนี้ไว้ก่อนแล้ว) → ใช้ `id` เดิมร่วมกันและเก็บ `raw_*_name` (ไม่สร้างแถวซ้ำ)
     5. หากไม่เคยมีในระบบเลย → สร้างแถวใหม่ (`status = pending`, `canonical_id = null`, `category_id = null`, `requested_by = $user->id`, สร้าง `slug` อัตโนมัติ) เพื่อส่งเข้าคิวให้ Admin จัดกลุ่มข้อมูลกลาง
   - **การคงคำดิบบนประกาศงาน:** Response จะส่ง `name` ของ `job_role` และ `skills.*` เป็นค่าคำดิบที่ผู้ประกอบการเลือกหรือพิมพ์ (`raw_*_name ?? model.name`) เสมอ แม้ภายหลัง Admin จะผูกคำนั้นเข้ากับข้อมูลกลางแล้วก็ตาม (พร้อมแนบ `canonical_name` และ `is_mapped` มาให้ด้วย)
5. **ความเข้มงวดของ Validation (`save_draft` vs `submit`):**
   - ข้อมูลหลักของงาน (`title`, `job_role_id` หรือ `job_role_name`, `description`, `employment_type`, `work_mode`, `positions`) บังคับกรอกทั้งตอน `save_draft` และ `submit`
   - `description` เก็บเป็น **Plain Text** สูงสุด `10,000` ตัวอักษร
   - `skills`: ตอน `save_draft` ระบุได้ `0–15` รายการ; ตอน `submit` บังคับ `1–15` รายการ และต้องมี `is_required: true` อย่างน้อย 1 ทักษะ (ห้ามระบุทักษะ `id` หรือชื่อซ้ำกันในประกาศเดียว)
   - `expires_at`: รับ `YYYY-MM-DD` (nullable), เก็บเป็น `23:59:59` (`Asia/Bangkok`), ส่งกลับเป็น ISO-8601 พร้อม `is_expired`
6. **กติกาการคำนวณสถิติ (`is_counted_in_stats` & `defer`):**
   - ประกาศงานที่เผยแพร่แล้ว (`approved`) จะแสดงบน Job Board ทันที แต่จะถูกนับเข้าสถิติความต้องการทักษะ (`is_counted_in_stats = true`) **เฉพาะเมื่อทั้งตำแหน่งงานและทักษะทุกรายการในประกาศนั้นจัดกลุ่มเข้าข้อมูลกลางครบแล้ว (`is_mapped = true` ทุกตัว)**
   - ทุกครั้งที่เผยแพร่ แก้ไข หรือลบประกาศงานที่กระทบข้อมูลสถิติ ฝั่ง BE ต้องเรียก `defer(fn () => app(RecalculateJobRoleStats::class)->execute(...))` (ถ้าย้ายตำแหน่งงานให้คำนวณทั้งตำแหน่งเดิมและตำแหน่งใหม่) และสั่ง `Cache::forget('public_overview')`

---

## ตารางการเปลี่ยนสถานะและจัดการ Metadata (State Transition Table)

| การเปลี่ยนสถานะ | `submitted_at` | `approved_at` | `reviewed_by` | `rejection_reason` | `closed_at` | คำนวณสถิติใหม่ (`defer`) |
|---|---|---|---|---|---|---|
| สร้างใหม่ → `draft` (`save_draft`) | `null` | `null` | `null` | `null` | `null` | ไม่ |
| สร้างใหม่ → `approved` (`submit`) | `now()` | `now()` | `null` | `null` | `null` | **ใช่** (หากคำทุกตัว `is_mapped`) |
| `draft` → `draft` (`PUT save_draft`) | `null` | `null` | `null` | **คงเดิม** | `null` | ไม่ |
| `draft` / `rejected` → `approved` (`PUT submit` / `/submit`) | `now()` | `now()` | **`null` (ล้าง)** | **`null` (ล้าง)** | `null` | **ใช่** (หากคำทุกตัว `is_mapped`) |
| `rejected` → `draft` (`PUT save_draft`) | `null` | `null` | `null` | **คงเดิม** | `null` | ไม่ |
| `approved` → `approved` (`PUT submit`) | `now()` | **คงเดิม** | `null` | `null` | `null` | **ใช่** (ทั้ง `oldJobRoleId` และ `newJobRoleId`) |
| `approved` → `draft` (`PUT save_draft`) | `null` | **`null` (ล้าง)** | `null` | `null` | `null` | **ใช่** (`oldJobRoleId`) |
| `approved` → `closed` (`/close`) | คงเดิม | คงเดิม | คงเดิม | คงเดิม | `now()` | **ไม่** *(ยังนับในสถิติ)* |
| Admin ถอดถอน → `rejected` | คงเดิม | **`null` (ล้าง)** | `$admin->id` | เหตุผลที่ถอดถอน | คงเดิม | **ใช่** (`oldJobRoleId`) |
| ลบ (`DELETE` — Soft Delete) | คงเดิม | คงเดิม | คงเดิม | คงเดิม | คงเดิม | **ใช่** หากเดิม `approved`/`closed` ที่มี `approved_at` |

---

## โครงสร้างข้อมูลมาตรฐาน

### 1. `EmployerJobPostingSummary` (`GET /api/v1/employer/job-postings`)

```json
{
  "id": 101,
  "title": "Backend Developer (Laravel)",
  "job_role": {
    "id": 1,
    "name": "Backend Developer",
    "canonical_name": "Backend Developer",
    "slug": "backend-developer",
    "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
    "is_mapped": true,
    "is_available": true
  },
  "employment_type": {
    "value": "full_time",
    "label": "งานประจำ (Full-time)"
  },
  "work_mode": {
    "value": "hybrid",
    "label": "ไฮบริด (Hybrid)"
  },
  "location": "กรุงเทพมหานคร (อโศก)",
  "salary_min": 30000,
  "salary_max": 45000,
  "positions": 2,
  "skills_count": 3,
  "unmapped_skills_count": 1,
  "is_counted_in_stats": false,
  "status": {
    "value": "approved",
    "label": "เผยแพร่แล้ว"
  },
  "is_expired": false,
  "rejection_reason": null,
  "submitted_at": "2026-12-24T10:15:00+07:00",
  "approved_at": "2026-12-24T10:15:00+07:00",
  "closed_at": null,
  "expires_at": "2027-02-28T23:59:59+07:00",
  "created_at": "2026-12-24T10:10:00+07:00",
  "updated_at": "2026-12-24T10:15:00+07:00"
}
```

### 2. `EmployerJobPostingDetail` (`GET /{id}`, `POST`, `PUT`, `/submit`, `/close`)

เหมือน `EmployerJobPostingSummary` โดยเพิ่ม `description` และรายการ `skills` เต็มรูปแบบ:

```json
{
  "id": 101,
  "title": "Backend Developer (Laravel)",
  "description": "พัฒนาและดูแลระบบ API ด้วย Laravel 13 และ MySQL\n\nวิธีสมัครงาน: ส่งเรซูเม่มาที่ hr@techcorp.local",
  "job_role": {
    "id": 1,
    "name": "Backend Developer",
    "canonical_name": "Backend Developer",
    "slug": "backend-developer",
    "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
    "is_mapped": true,
    "is_available": true
  },
  "employment_type": {
    "value": "full_time",
    "label": "งานประจำ (Full-time)"
  },
  "work_mode": {
    "value": "hybrid",
    "label": "ไฮบริด (Hybrid)"
  },
  "location": "กรุงเทพมหานคร (อโศก)",
  "salary_min": 30000,
  "salary_max": 45000,
  "positions": 2,
  "skills_count": 3,
  "unmapped_skills_count": 1,
  "is_counted_in_stats": false,
  "skills": [
    {
      "skill_id": 42,
      "name": "JS",
      "canonical_name": "JavaScript",
      "slug": "js",
      "category_name": "การพัฒนาซอฟต์แวร์และระบบ",
      "required_level": {
        "value": 3,
        "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง"
      },
      "is_required": true,
      "is_mapped": true,
      "is_available": true
    },
    {
      "skill_id": 105,
      "name": "Laravel 13",
      "canonical_name": null,
      "slug": "skill-01jfw9k2x",
      "category_name": null,
      "required_level": {
        "value": 3,
        "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง"
      },
      "is_required": true,
      "is_mapped": false,
      "is_available": true
    }
  ],
  "status": {
    "value": "approved",
    "label": "เผยแพร่แล้ว"
  },
  "is_expired": false,
  "rejection_reason": null,
  "submitted_at": "2026-12-24T10:15:00+07:00",
  "approved_at": "2026-12-24T10:15:00+07:00",
  "closed_at": null,
  "expires_at": "2027-02-28T23:59:59+07:00",
  "created_at": "2026-12-24T10:10:00+07:00",
  "updated_at": "2026-12-24T10:15:00+07:00"
}
```

> หมายเหตุ: `is_available` เป็น `false` เฉพาะเมื่อรายการนั้นถูก Admin กดปฏิเสธ (`status = rejected`) หรือถูก Soft Delete ภายหลัง (คำใหม่ที่เพิ่งพิมพ์ซึ่งมี `status = pending` ถือว่า `is_available: true` แต่ `is_mapped: false` เพื่อให้ผู้ประกอบการแก้ไขโพสต์ต่อได้โดยไม่ติดบล็อก)

---

## 1. `GET /api/v1/employer/job-postings` — รายการประกาศงานของบริษัทตนเอง

- **สิทธิ์การเข้าถึง:** `Role: employer`
- **Query Parameters:** `status` (`draft`, `approved`, `rejected`, `closed`), `q`, `page` (default `1`), `per_page` (default `15`, max `50`)
- **Success Response (`200 OK`):** รายการแบ่งหน้าของ `EmployerJobPostingSummary` พร้อม `meta.status_counts`:

```json
{
  "status_counts": {
    "all": 4,
    "draft": 1,
    "approved": 2,
    "rejected": 0,
    "closed": 1
  }
}
```

---

## 2. `GET /api/v1/employer/job-postings/{jobPosting}` — ดูรายละเอียดประกาศงาน

- **สิทธิ์การเข้าถึง:** `Role: employer` (เฉพาะประกาศของบริษัทตนเอง ทุกสถานะบริษัท)
- **Success Response (`200 OK`):** `{ "data": EmployerJobPostingDetail }`

---

## 3. `POST /api/v1/employer/job-postings` — สร้างประกาศรับสมัครงานใหม่

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (บริษัทต้องมีสถานะ `approved`; หากถูกระงับ `rejected` ตอบ `403 FORBIDDEN`)

### ฟิลด์ใน Request Body (ใช้ร่วมกันทั้ง `POST` และ `PUT`)

| ชื่อฟิลด์ | ชนิด | จำเป็น | กฎการตรวจสอบ (Validation) | คำอธิบาย |
|---|---|---|---|---|
| `action` | `string` | ใช่ | `required`, `in:save_draft,submit` | `"save_draft"` บันทึกฉบับร่าง / `"submit"` เผยแพร่ขึ้นหน้าเว็บทันที |
| `title` | `string` | ใช่ | `required`, `string`, `max:255` | ชื่อประกาศรับสมัครงาน |
| `job_role_id` | `int\|null` | เลือกอย่างใดอย่างหนึ่ง | `nullable`, `required_without:job_role_name`, `prohibits:job_role_name`, `integer` (ต้องไม่เป็น `rejected` หรือ Soft Delete) | รหัสตำแหน่งงานหรือคำพ้องที่เลือกจาก Combobox |
| `job_role_name` | `string\|null` | เลือกอย่างใดอย่างหนึ่ง | `nullable`, `required_without:job_role_id`, `prohibits:job_role_id`, `string`, `max:255` | ชื่อตำแหน่งงานที่ผู้ประกอบการพิมพ์ใหม่ |
| `description` | `string` | ใช่ | `required`, `string`, `max:10000` | รายละเอียดงาน คุณสมบัติ และช่องทางการสมัคร (Plain Text) |
| `employment_type` | `string` | ใช่ | `required`, `Rule::enum(EmploymentType::class)` | `full_time`, `part_time`, `contract`, `internship`, `cooperative` |
| `work_mode` | `string` | ใช่ | `required`, `Rule::enum(WorkMode::class)` | `onsite`, `hybrid`, `remote` |
| `location` | `string\|null` | ไม่ | `nullable`, `string`, `max:255` | สถานที่ปฏิบัติงาน |
| `salary_min` | `int\|null` | ไม่ | `nullable`, `integer`, `min:0` | เงินเดือนขั้นต่ำ (บาท/เดือน) |
| `salary_max` | `int\|null` | ไม่ | `nullable`, `integer`, `min:0`, `gte:salary_min` | เงินเดือนขั้นสูง (บาท/เดือน) |
| `positions` | `int` | ใช่ | `required`, `integer`, `min:1`, `max:999` | จำนวนอัตราที่เปิดรับ |
| `expires_at` | `string\|null` | ไม่ | `nullable`, `date_format:Y-m-d`; ตรวจ `after_or_equal:today` ใน `POST` และเมื่อเปลี่ยนค่าหรือ `action = submit` ใน `PUT` | วันปิดรับสมัคร |
| `skills` | `array` | เฉพาะ `submit` | `save_draft`: `nullable`, `array`, `max:15`; `submit`: `required`, `array`, `min:1`, `max:15` และต้องมี `is_required = true` อย่างน้อย 1 รายการ | รายการทักษะ (หลังจับคู่แล้วห้ามชี้ไปที่ `skill_id` ตัวเดียวกันซ้ำในประกาศเดียว) |
| `skills.*.skill_id` | `int\|null` | เลือกอย่างใดอย่างหนึ่ง | `nullable`, `required_without:skills.*.skill_name`, `prohibits:skills.*.skill_name`, `integer` | รหัสทักษะหรือคำพ้องที่เลือกจาก Combobox |
| `skills.*.skill_name` | `string\|null` | เลือกอย่างใดอย่างหนึ่ง | `nullable`, `required_without:skills.*.skill_id`, `prohibits:skills.*.skill_id`, `string`, `max:255` | ชื่อทักษะที่ผู้ประกอบการพิมพ์ใหม่ |
| `skills.*.required_level` | `int` | ใช่ | `required`, `integer`, `Rule::enum(SkillLevel::class)` (`1`–`5`) | ระดับความเชี่ยวชาญที่ต้องการ (1–5) |
| `skills.*.is_required` | `bool` | ใช่ | `required`, `boolean` | `true` = ทักษะจำเป็น / `false` = พิจารณาเป็นพิเศษ |

### Request Body ตัวอย่าง (ผสมทั้งเลือกคำที่มีอยู่และพิมพ์คำใหม่)

```json
{
  "action": "submit",
  "title": "Backend Developer (Laravel)",
  "job_role_id": 1,
  "description": "พัฒนาและดูแลระบบ API ด้วย Laravel 13 และ MySQL\n\nวิธีสมัครงาน: ส่งเรซูเม่มาที่ hr@techcorp.local",
  "employment_type": "full_time",
  "work_mode": "hybrid",
  "location": "กรุงเทพมหานคร (อโศก)",
  "salary_min": 30000,
  "salary_max": 45000,
  "positions": 2,
  "expires_at": "2027-02-28",
  "skills": [
    { "skill_id": 42, "required_level": 3, "is_required": true },
    { "skill_name": "Laravel 13", "required_level": 3, "is_required": true },
    { "skill_id": 2, "required_level": 3, "is_required": false }
  ]
}
```

### Success Response (`201 Created`)

- กรณี `action = "save_draft"`: `message` = `"บันทึกฉบับร่างประกาศงานเรียบร้อยแล้ว"`
- กรณี `action = "submit"`: `message` = `"สร้างและเผยแพร่ประกาศงานเรียบร้อยแล้ว"`

---

## 4. `PUT /api/v1/employer/job-postings/{jobPosting}` — แก้ไขประกาศรับสมัครงาน

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (บริษัท `approved` และสถานะประกาศไม่ใช่ `closed`)
- **Success Response (`200 OK`):** คืน `EmployerJobPostingDetail` พร้อม `message`:
  - `action = "save_draft"`: `"บันทึกเป็นฉบับร่างเรียบร้อยแล้ว"`
  - `action = "submit"`: `"อัปเดตและเผยแพร่ประกาศงานเรียบร้อยแล้ว"`

---

## 5. `POST /api/v1/employer/job-postings/{jobPosting}/submit` — เผยแพร่ประกาศงานทันที (ปุ่มลัดจากรายการ)

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (บริษัทสถานะ `approved`)
- **เงื่อนไข:** ประกาศงานอยู่ในสถานะ `draft` หรือ `rejected`, ตำแหน่งงานและทักษะ `1–15` รายการต้องมี `is_available = true` ทั้งหมด (อนุญาตคำใหม่ที่ `status = pending` ได้), มี `is_required = true` อย่างน้อย 1 ทักษะ, และ `expires_at` ยังไม่หมดอายุ
- **ผลลัพธ์:** เปลี่ยนเป็น `status = approved`, `submitted_at = now()`, `approved_at = now()`, ล้าง `rejection_reason = null`, คำนวณสถิติใหม่ (หากจัดกลุ่มครบทุกคำ) และล้าง Cache `public_overview`

---

## 6. `POST /api/v1/employer/job-postings/{jobPosting}/close` — ปิดรับสมัครประกาศงาน

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (บริษัทสถานะ `approved`)
- **เงื่อนไข:** ประกาศงานต้องอยู่ในสถานะ `approved` → เปลี่ยนเป็น `closed`, ตั้ง `closed_at = now()` (ยังคงนับอยู่ในสถิติหากจัดกลุ่มครบทุกคำ) และล้าง Cache `public_overview`

---

## 7. `DELETE /api/v1/employer/job-postings/{jobPosting}` — ลบประกาศงาน (Soft Delete)

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (เฉพาะประกาศของบริษัทตนเอง ทุกสถานะบริษัท)
- **ผลลัพธ์ฝั่ง Server:** Soft Delete, คำนวณสถิติใหม่หากประกาศเคยถูกนับในสถิติ, และล้าง Cache `public_overview`
