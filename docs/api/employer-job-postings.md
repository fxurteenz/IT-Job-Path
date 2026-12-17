# Employer Job Postings (การจัดการประกาศรับสมัครงานของผู้ประกอบการ)

> สถานะสัญญา: `Agreed`

เอกสารนี้กำหนดสัญญากลางระหว่างทีม **Backend (BE)** และ **Frontend (FE)** สำหรับระบบดูรายการ เพิ่ม แก้ไข เปลี่ยนสถานะ และลบประกาศรับสมัครงานของผู้ประกอบการภายใต้ `/api/v1/employer/job-postings` ตามมาตรฐานใน [`README.md`](./README.md)

---

## ข้อตกลงพฤติกรรมระบบร่วมกัน (BE & FE Flow Agreement)

1. **การยืนยันตัวตนและสิทธิ์การเข้าถึง:**
   - ทุก Endpoint อยู่ภายใต้ Middleware `auth:sanctum` และ `role:employer`
   - ทุก Endpoint ที่เปลี่ยนแปลงข้อมูล (`POST`, `PUT`, `DELETE`) ต้องติด Middleware `RequireSpaSession` และส่ง CSRF Header (`X-XSRF-TOKEN`) ผ่าน `resources/js/api/client.js`
   - **การป้องกันข้ามบริษัท (Company Scoping):** ค้นหาประกาศงานด้วยเงื่อนไข `where('company_id', $user->company_id)` เสมอ หากไม่พบหรือเป็นประกาศของบริษัทอื่นให้ตอบ **`404 NOT_FOUND`** (ไม่เปิดเผยว่า ID ของบริษัทอื่นมีอยู่จริง และไม่ให้ติด `422` ก่อน)
2. **สิทธิ์ตามสถานะบริษัท (`company.status`):**
   - `approved`: ใช้งานได้ทุกคำสั่ง (`save_draft`, `submit`, `withdraw`, `close`, `delete`)
   - `pending`: สร้าง / แก้ไข / ดึงกลับ / ลบ **ฉบับร่าง (`draft`)** รอไว้ได้ แต่หากส่ง `action = "submit"` หรือเรียก `POST /{id}/submit` จะถูกปฏิเสธด้วย **`403 FORBIDDEN`**
   - `rejected`: ดูรายการ/รายละเอียดเดิม และลบประกาศได้เท่านั้น ห้ามสร้าง แก้ไข หรือเปลี่ยนสถานะใดๆ (**`403 FORBIDDEN`**)
3. **ความเข้มงวดของ Validation (`save_draft` vs `submit`):**
   - ข้อมูลหลักของงาน (`title`, `job_role_id`, `description`, `employment_type`, `work_mode`, `positions`) บังคับกรอกทั้งตอน `save_draft` และ `submit`
   - `description` เก็บเป็น **Plain Text** สูงสุด `10,000` ตัวอักษร (ฝั่ง FE แสดงผลด้วย `x-text` และ `whitespace-pre-line`) และผู้ประกอบการระบุช่องทางสมัครงานไว้ในข้อความนี้ร่วมกับข้อมูลติดต่อของบริษัท
   - `skills` (ทักษะที่ต้องการ):
     - ตอน `save_draft`: ระบุได้ **`0` ถึง `15` รายการ**
     - ตอน `submit`: บังคับ **`1` ถึง `15` รายการ** และต้องมีรายการที่ **`is_required: true` อย่างน้อย 1 ทักษะ**
   - `salary_min` / `salary_max`: กรอกเฉพาะขั้นต่ำ, เฉพาะขั้นสูง, กรอกเป็นช่วง (`salary_max >= salary_min`), หรือเว้นว่างทั้งคู่ (`null, null` = แสดง `"เงินเดือนตามตกลง"`) ได้ทั้งหมด
   - `expires_at` (วันหมดเขตรับสมัคร):
     - Request รับเป็น `YYYY-MM-DD` (nullable) โดยฝั่ง BE บันทึกเป็นเวลา **`23:59:59` (`Asia/Bangkok`)** ของวันที่เลือก
     - Response ส่งเป็น **ISO-8601** (เช่น `"2027-02-28T23:59:59+07:00"`) พร้อมฟิลด์คำนวณ **`is_expired`** (`boolean`: `true` เมื่อ `expires_at !== null` และเลยเวลาปัจจุบันแล้ว)
     - ตอนแก้ไข (`PUT`): ตรวจกฎ `after_or_equal:today` **เฉพาะเมื่อมีการเปลี่ยนค่า `expires_at` หรือเมื่อกด `action = "submit"`** (ตอน `save_draft` ยอมรับวันที่เดิมได้)
4. **ข้อมูลอ้างอิงที่ถูก Admin ปิดใช้งานภายหลัง (`is_available`):**
   - Endpoint ดูรายละเอียด (`GET /{id}`) ดึง `jobRole` และ `skills` ด้วย `withTrashed()` พร้อมแนบฟิลด์ **`is_available`** (`true` เมื่อ `deleted_at IS NULL` และ `status = approved`)
   - ฝั่ง FE แสดงป้ายเตือนให้เอาทักษะ/ตำแหน่งที่ `is_available: false` ออกก่อนบันทึก และในโหมดคัดลอกประกาศ (`/employer/job-postings/create?from={id}`) จะกรองรายการที่ `is_available: false` ออกให้อัตโนมัติพร้อมแจ้งเตือน
5. **การป้องกันการชนกัน (Concurrency) และการอัปเดตสถิติ:**
   - ทุก Action ที่เปลี่ยนสถานะหรือแก้ไขข้อมูลต้องรันภายใต้ `DB::transaction()` + `lockForUpdate()` และตรวจสถานะล่าสุดก่อนบันทึก (หากผิดสถานะให้ตอบ **`409 CONFLICT`**)
   - เมื่อแก้ไขประกาศที่เดิมเป็น `approved` (เปลี่ยนเป็น `pending` หรือ `draft`) หรือลบประกาศที่เดิมเป็น `approved`/`closed` ที่มี `approved_at !== null` ฝั่ง BE ต้องเรียก `defer(fn () => app(RecalculateJobRoleStats::class)->execute($oldJobRoleId))` ทันที

---

## ตารางการเปลี่ยนสถานะและจัดการ Metadata (State Transition Table)

| การเปลี่ยนสถานะ | `submitted_at` | `approved_at` | `reviewed_by` | `rejection_reason` | `closed_at` | คำนวณสถิติใหม่ (`defer`) |
|---|---|---|---|---|---|---|
| สร้างใหม่ → `draft` | `null` | `null` | `null` | `null` | `null` | ไม่ |
| สร้างใหม่ → `pending` | `now()` | `null` | `null` | `null` | `null` | ไม่ |
| `draft` → `draft` (`PUT`) | `null` | `null` | `null` | **คงเดิม** | `null` | ไม่ |
| `draft` / `rejected` → `pending` (`PUT` / `/submit`) | `now()` | `null` | `null` | **`null` (ล้าง)** | `null` | ไม่ |
| `rejected` → `draft` (`PUT`) | `null` | `null` | `null` | **คงเดิม** | `null` | ไม่ |
| `pending` → `pending` (`PUT`) | `now()` | `null` | `null` | `null` | `null` | ไม่ |
| `pending` → `draft` (`PUT` / `/withdraw`) | **`null` (ล้าง)** | `null` | `null` | `null` | `null` | ไม่ |
| `approved` → `pending` (`PUT action=submit`) | `now()` | **`null` (ล้าง)** | **`null` (ล้าง)** | `null` | `null` | **ใช่** (`oldJobRoleId`) |
| `approved` → `draft` (`PUT action=save_draft`) | `null` | **`null` (ล้าง)** | **`null` (ล้าง)** | `null` | `null` | **ใช่** (`oldJobRoleId`) |
| `approved` → `closed` (`/close`) | คงเดิม | คงเดิม | คงเดิม | คงเดิม | `now()` | **ไม่** *(ยังนับในสถิติ)* |
| ลบ (`DELETE` — Soft Delete) | คงเดิม | คงเดิม | คงเดิม | คงเดิม | คงเดิม | **ใช่** หากเดิม `approved`/`closed` ที่มี `approved_at` |

---

## โครงสร้างข้อมูลมาตรฐาน

### 1. `EmployerJobPostingSummary` (ใช้ในหน้ารายการ `GET /api/v1/employer/job-postings`)

```json
{
  "id": 101,
  "title": "Backend Developer (Laravel)",
  "job_role": {
    "id": 1,
    "name": "Backend Developer",
    "slug": "backend-developer",
    "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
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
  "status": {
    "value": "approved",
    "label": "เผยแพร่แล้ว"
  },
  "is_expired": false,
  "rejection_reason": null,
  "submitted_at": "2026-12-10T09:30:00+07:00",
  "approved_at": "2026-12-11T14:00:00+07:00",
  "closed_at": null,
  "expires_at": "2027-02-28T23:59:59+07:00",
  "created_at": "2026-12-10T09:00:00+07:00",
  "updated_at": "2026-12-11T14:00:00+07:00"
}
```

### 2. `EmployerJobPostingDetail` (ใช้ในหน้าแก้ไข / ผลลัพธ์จาก `GET /{id}`, `POST`, `PUT`, `/submit`, `/withdraw`, `/close`)

เหมือน `EmployerJobPostingSummary` โดยเพิ่มฟิลด์ `description` และรายการ `skills` เต็มรูปแบบ:

```json
{
  "id": 101,
  "title": "Backend Developer (Laravel)",
  "description": "พัฒนาและดูแลระบบ API ด้วย Laravel 13 และ MySQL\n\nวิธีสมัครงาน: ส่งเรซูเม่มาที่ hr@techcorp.local",
  "job_role": {
    "id": 1,
    "name": "Backend Developer",
    "slug": "backend-developer",
    "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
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
  "skills_count": 2,
  "skills": [
    {
      "skill_id": 3,
      "name": "PHP และ Laravel Framework",
      "slug": "php-laravel",
      "category_name": "การพัฒนาซอฟต์แวร์และระบบ",
      "required_level": {
        "value": 3,
        "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate)"
      },
      "is_required": true,
      "is_available": true
    },
    {
      "skill_id": 2,
      "name": "SQL และฐานข้อมูลเชิงสัมพันธ์",
      "slug": "sql-relational-database",
      "category_name": "การพัฒนาซอฟต์แวร์และระบบ",
      "required_level": {
        "value": 3,
        "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate)"
      },
      "is_required": false,
      "is_available": true
    }
  ],
  "status": {
    "value": "approved",
    "label": "เผยแพร่แล้ว"
  },
  "is_expired": false,
  "rejection_reason": null,
  "submitted_at": "2026-12-10T09:30:00+07:00",
  "approved_at": "2026-12-11T14:00:00+07:00",
  "closed_at": null,
  "expires_at": "2027-02-28T23:59:59+07:00",
  "created_at": "2026-12-10T09:00:00+07:00",
  "updated_at": "2026-12-11T14:00:00+07:00"
}
```

---

## 1. `GET /api/v1/employer/job-postings` — รายการประกาศงานของบริษัท

- **สิทธิ์การเข้าถึง:** `Role: employer` (ทุกสถานะบริษัท)
- **ผู้รับผิดชอบ:** BE-2 / FE-2

### Query Parameters

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `status` | `string` | ไม่ | — | กรองตามสถานะ: `draft`, `pending`, `approved`, `rejected`, `closed` |
| `q` | `string` | ไม่ | — | ค้นหาตามชื่อตำแหน่งงาน (`title`) |
| `page` | `int` | ไม่ | `1` | หน้าที่ต้องการ |
| `per_page` | `int` | ไม่ | `15` | จำนวนรายการต่อหน้า (1–50) |

### ข้อตกลงสำหรับ `meta.status_counts`
- นับจำนวนประกาศงานทั้งหมดของบริษัทที่ยังไม่ถูก Soft Delete แยกตาม `status`
- **ไม่ขึ้นกับตัวกรอง `status` และไม่ขึ้นกับคำค้น `q`** เพื่อให้ตัวเลขบนแท็บและหน้า Dashboard คงที่เสมอ

### Success Response (`200 OK`)

> FE สามารถคัดลอก JSON ก้อนนี้ไปใช้ใน `resources/js/mocks/employer-job-postings.json` ได้โดยตรง

```json
{
  "data": [
    {
      "id": 105,
      "title": "Backend Developer (ฉบับร่างรอเพิ่มเติมรายละเอียด)",
      "job_role": {
        "id": 1,
        "name": "Backend Developer",
        "slug": "backend-developer",
        "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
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
      "location": "กรุงเทพมหานคร",
      "salary_min": 28000,
      "salary_max": null,
      "positions": 1,
      "skills_count": 2,
      "status": {
        "value": "draft",
        "label": "ฉบับร่าง"
      },
      "is_expired": false,
      "rejection_reason": null,
      "submitted_at": null,
      "approved_at": null,
      "closed_at": null,
      "expires_at": null,
      "created_at": "2026-12-16T10:00:00+07:00",
      "updated_at": "2026-12-16T10:15:00+07:00"
    },
    {
      "id": 104,
      "title": "Junior Frontend Developer (Tailwind & Alpine)",
      "job_role": {
        "id": 2,
        "name": "Frontend Developer",
        "slug": "frontend-developer",
        "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
        "is_available": true
      },
      "employment_type": {
        "value": "full_time",
        "label": "งานประจำ (Full-time)"
      },
      "work_mode": {
        "value": "remote",
        "label": "ทำงานทางไกล (Remote)"
      },
      "location": null,
      "salary_min": null,
      "salary_max": null,
      "positions": 2,
      "skills_count": 3,
      "status": {
        "value": "rejected",
        "label": "ไม่อนุมัติ"
      },
      "is_expired": false,
      "rejection_reason": "กรุณาระบุขอบเขตหน้าที่รับผิดชอบและช่องทางการสมัครงานให้ชัดเจนยิ่งขึ้น",
      "submitted_at": "2026-12-12T11:00:00+07:00",
      "approved_at": null,
      "closed_at": null,
      "expires_at": "2027-01-31T23:59:59+07:00",
      "created_at": "2026-12-12T10:30:00+07:00",
      "updated_at": "2026-12-13T09:00:00+07:00"
    },
    {
      "id": 101,
      "title": "Backend Developer (Laravel)",
      "job_role": {
        "id": 1,
        "name": "Backend Developer",
        "slug": "backend-developer",
        "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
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
      "status": {
        "value": "approved",
        "label": "เผยแพร่แล้ว"
      },
      "is_expired": false,
      "rejection_reason": null,
      "submitted_at": "2026-12-10T09:30:00+07:00",
      "approved_at": "2026-12-11T14:00:00+07:00",
      "closed_at": null,
      "expires_at": "2027-02-28T23:59:59+07:00",
      "created_at": "2026-12-10T09:00:00+07:00",
      "updated_at": "2026-12-11T14:00:00+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 5,
    "last_page": 1,
    "status_counts": {
      "all": 5,
      "draft": 1,
      "pending": 1,
      "approved": 1,
      "rejected": 1,
      "closed": 1
    }
  },
  "links": {
    "first": "http://localhost:8000/api/v1/employer/job-postings?page=1",
    "last": "http://localhost:8000/api/v1/employer/job-postings?page=1",
    "prev": null,
    "next": null
  }
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `401` | `UNAUTHENTICATED` | ยังไม่ได้เข้าสู่ระบบหรือ Session หมดอายุ |
| `403` | `FORBIDDEN` | ผู้ใช้ไม่ได้มีบทบาทเป็น `employer` |

---

## 2. `GET /api/v1/employer/job-postings/{jobPosting}` — ดูรายละเอียดประกาศงาน

- **สิทธิ์การเข้าถึง:** `Role: employer` (เฉพาะประกาศของบริษัทตนเอง ทุกสถานะบริษัท)
- **ผู้รับผิดชอบ:** BE-2 / FE-3 (ใช้ทั้งในหน้าแก้ไขและโหมดคัดลอก `?from={id}`)

### Success Response (`200 OK`)

> FE สามารถคัดลอก JSON ก้อนนี้ไปใช้ใน `resources/js/mocks/employer-job-posting-detail.json` ได้โดยตรง

```json
{
  "data": {
    "id": 101,
    "title": "Backend Developer (Laravel)",
    "description": "พัฒนาและดูแลระบบ API ด้วย Laravel 13 และ MySQL\n\nวิธีสมัครงาน: ส่งเรซูเม่มาที่ hr@techcorp.local",
    "job_role": {
      "id": 1,
      "name": "Backend Developer",
      "slug": "backend-developer",
      "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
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
    "skills_count": 2,
    "skills": [
      {
        "skill_id": 3,
        "name": "PHP และ Laravel Framework",
        "slug": "php-laravel",
        "category_name": "การพัฒนาซอฟต์แวร์และระบบ",
        "required_level": {
          "value": 3,
          "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate)"
        },
        "is_required": true,
        "is_available": true
      },
      {
        "skill_id": 2,
        "name": "SQL และฐานข้อมูลเชิงสัมพันธ์",
        "slug": "sql-relational-database",
        "category_name": "การพัฒนาซอฟต์แวร์และระบบ",
        "required_level": {
          "value": 3,
          "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate)"
        },
        "is_required": false,
        "is_available": true
      }
    ],
    "status": {
      "value": "approved",
      "label": "เผยแพร่แล้ว"
    },
    "is_expired": false,
    "rejection_reason": null,
    "submitted_at": "2026-12-10T09:30:00+07:00",
    "approved_at": "2026-12-11T14:00:00+07:00",
    "closed_at": null,
    "expires_at": "2027-02-28T23:59:59+07:00",
    "created_at": "2026-12-10T09:00:00+07:00",
    "updated_at": "2026-12-11T14:00:00+07:00"
  }
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `401` | `UNAUTHENTICATED` | ยังไม่ได้เข้าสู่ระบบ |
| `404` | `NOT_FOUND` | ไม่พบประกาศงาน หรือเป็นประกาศของบริษัทอื่น |

---

## 3. `POST /api/v1/employer/job-postings` — สร้างประกาศรับสมัครงานใหม่

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession`
  - บริษัท `approved`: ส่งได้ทั้ง `action = "save_draft"` และ `action = "submit"`
  - บริษัท `pending`: ส่งได้เฉพาะ `action = "save_draft"` (ถ้าส่ง `submit` จะได้ `403`)
  - บริษัท `rejected`: ถูกปฏิเสธทั้งหมด (`403`)
- **ผู้รับผิดชอบ:** BE-3 / FE-3

### ฟิลด์ใน Request Body (ใช้ร่วมกันทั้ง `POST` และ `PUT`)

| ชื่อฟิลด์ | ชนิด | จำเป็น | กฎการตรวจสอบ (Validation) | คำอธิบาย |
|---|---|---|---|---|
| `action` | `string` | ใช่ | `required`, `in:save_draft,submit` | `"save_draft"` บันทึกฉบับร่าง / `"submit"` ส่งขออนุมัติ |
| `title` | `string` | ใช่ | `required`, `string`, `max:255` | ชื่อตำแหน่งงาน |
| `job_role_id` | `int` | ใช่ | `required`, `integer`, `exists:job_roles,id` ที่ `status = approved` และ `deleted_at IS NULL` | รหัสกลุ่มตำแหน่งงานกลาง |
| `description` | `string` | ใช่ | `required`, `string`, `max:10000` | รายละเอียดงาน คุณสมบัติ และช่องทางการสมัคร (Plain Text) |
| `employment_type` | `string` | ใช่ | `required`, `Rule::enum(EmploymentType::class)` | `full_time`, `part_time`, `contract`, `internship`, `cooperative` |
| `work_mode` | `string` | ใช่ | `required`, `Rule::enum(WorkMode::class)` | `onsite`, `hybrid`, `remote` |
| `location` | `string\|null` | ไม่ | `nullable`, `string`, `max:255` | สถานที่ปฏิบัติงาน |
| `salary_min` | `int\|null` | ไม่ | `nullable`, `integer`, `min:0` | เงินเดือนขั้นต่ำ (บาท/เดือน) |
| `salary_max` | `int\|null` | ไม่ | `nullable`, `integer`, `min:0`, `gte:salary_min` (เมื่อ `salary_min` ไม่เป็น `null`) | เงินเดือนขั้นสูง (บาท/เดือน) |
| `positions` | `int` | ใช่ | `required`, `integer`, `min:1`, `max:999` | จำนวนอัตราที่เปิดรับ |
| `expires_at` | `string\|null` | ไม่ | `nullable`, `date_format:Y-m-d`; ตรวจ `after_or_equal:today` เสมอใน `POST` (ส่วนใน `PUT` ตรวจเฉพาะเมื่อเปลี่ยนค่าหรือ `action = submit`) | วันปิดรับสมัคร (BE เก็บเป็น `23:59:59` `Asia/Bangkok`) |
| `skills` | `array` | เฉพาะ `submit` | `save_draft`: `nullable`, `array`, `max:15`; `submit`: `required`, `array`, `min:1`, `max:15` และต้องมี `is_required = true` อย่างน้อย 1 รายการ | รายการทักษะและระดับความเชี่ยวชาญ |
| `skills.*.skill_id` | `int` | ใช่ | `required`, `integer`, `distinct`, `exists:skills,id` ที่ `status = approved` และ `deleted_at IS NULL` | รหัสทักษะกลาง (ห้ามซ้ำกันในประกาศเดียว) |
| `skills.*.required_level` | `int` | ใช่ | `required`, `integer`, `Rule::enum(SkillLevel::class)` (`1`–`5`) | ระดับความเชี่ยวชาญที่ต้องการ (1–5) |
| `skills.*.is_required` | `bool` | ใช่ | `required`, `boolean` | `true` = ทักษะจำเป็น / `false` = พิจารณาเป็นพิเศษ |

### Request Body ตัวอย่าง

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
    { "skill_id": 3, "required_level": 3, "is_required": true },
    { "skill_id": 2, "required_level": 3, "is_required": false }
  ]
}
```

### Success Response (`201 Created`)

- กรณี `action = "save_draft"`: `message` = `"บันทึกฉบับร่างประกาศงานเรียบร้อยแล้ว"`
- กรณี `action = "submit"`: `message` = `"สร้างและส่งประกาศงานเพื่อรอการตรวจสอบเรียบร้อยแล้ว"`

```json
{
  "data": {
    "id": 106,
    "title": "Backend Developer (Laravel)",
    "description": "พัฒนาและดูแลระบบ API ด้วย Laravel 13 และ MySQL\n\nวิธีสมัครงาน: ส่งเรซูเม่มาที่ hr@techcorp.local",
    "job_role": {
      "id": 1,
      "name": "Backend Developer",
      "slug": "backend-developer",
      "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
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
    "skills_count": 2,
    "skills": [
      {
        "skill_id": 3,
        "name": "PHP และ Laravel Framework",
        "slug": "php-laravel",
        "category_name": "การพัฒนาซอฟต์แวร์และระบบ",
        "required_level": {
          "value": 3,
          "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate)"
        },
        "is_required": true,
        "is_available": true
      },
      {
        "skill_id": 2,
        "name": "SQL และฐานข้อมูลเชิงสัมพันธ์",
        "slug": "sql-relational-database",
        "category_name": "การพัฒนาซอฟต์แวร์และระบบ",
        "required_level": {
          "value": 3,
          "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง (Intermediate)"
        },
        "is_required": false,
        "is_available": true
      }
    ],
    "status": {
      "value": "pending",
      "label": "รอตรวจสอบ"
    },
    "is_expired": false,
    "rejection_reason": null,
    "submitted_at": "2026-12-16T23:30:00+07:00",
    "approved_at": null,
    "closed_at": null,
    "expires_at": "2027-02-28T23:59:59+07:00",
    "created_at": "2026-12-16T23:30:00+07:00",
    "updated_at": "2026-12-16T23:30:00+07:00"
  },
  "message": "สร้างและส่งประกาศงานเพื่อรอการตรวจสอบเรียบร้อยแล้ว"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `401` | `UNAUTHENTICATED` | ยังไม่ได้เข้าสู่ระบบ |
| `403` | `FORBIDDEN` | บริษัทมีสถานะ `rejected` หรือบริษัท `pending` แต่ส่ง `action = "submit"` |
| `419` | `CSRF_MISMATCH` | CSRF Token หมดอายุหรือไม่ถูกต้อง |
| `422` | `VALIDATION_ERROR` | ข้อมูลไม่ครบ, `salary_max < salary_min`, ทักษะซ้ำ, ไม่มีทักษะที่ `is_required = true` ตอน `submit`, หรือรหัส `job_role_id`/`skill_id` ยังไม่ผ่านอนุมัติ |

---

## 4. `PUT /api/v1/employer/job-postings/{jobPosting}` — แก้ไขประกาศรับสมัครงาน

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (เฉพาะประกาศของบริษัทตนเองที่สถานะไม่ใช่ `closed`)
- **ผู้รับผิดชอบ:** BE-3 / FE-3
- **ผลลัพธ์ฝั่ง Server:**
  - อัปเดตข้อมูลและ `sync()` ตาราง `job_posting_skill` ภายใต้ `DB::transaction()` + `lockForUpdate()`
  - จัดการ Metadata ตามตาราง State Transition ด้านบน (หากประกาศเดิมเคย `approved` จะล้าง `approved_at`/`reviewed_by` และเรียก `defer(RecalculateJobRoleStats)` ของ `job_role_id` เดิม)

### Request Body

ใช้โครงสร้างเดียวกับ `POST /api/v1/employer/job-postings`

### Success Response (`200 OK`)

คืนโครงสร้าง `EmployerJobPostingDetail` พร้อม `message`:
- กรณี `action = "save_draft"`: `"บันทึกการแก้ไขฉบับร่างเรียบร้อยแล้ว"`
- กรณี `action = "submit"` (จาก `draft` / `rejected` / `pending`): `"อัปเดตและส่งประกาศงานเพื่อรอการตรวจสอบเรียบร้อยแล้ว"`
- กรณีแก้ประกาศที่เดิมเป็น `approved`: `"อัปเดตประกาศงานเรียบร้อยแล้ว ประกาศถูกนำกลับเข้าคิวรอผู้ดูแลระบบตรวจสอบใหม่"` (หรือ `"บันทึกเป็นฉบับร่างเรียบร้อยแล้ว ประกาศถูกซ่อนจากหน้าเว็บไซต์ชั่วคราว"` เมื่อ `action = "save_draft"`)

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `401` | `UNAUTHENTICATED` | ยังไม่ได้เข้าสู่ระบบ |
| `403` | `FORBIDDEN` | บริษัทมีสถานะ `rejected` หรือบริษัท `pending` แต่ส่ง `action = "submit"` |
| `404` | `NOT_FOUND` | ไม่พบประกาศงาน หรือเป็นประกาศของบริษัทอื่น |
| `409` | `CONFLICT` | ประกาศงานอยู่ในสถานะ `closed` (ปิดรับสมัครแล้วไม่สามารถแก้ไขได้) |
| `419` | `CSRF_MISMATCH` | CSRF Token หมดอายุหรือไม่ถูกต้อง |
| `422` | `VALIDATION_ERROR` | ข้อมูลไม่ผ่านการตรวจสอบ (เช่น ทักษะที่เลือกเดิมมี `is_available = false` แล้วยังไม่ได้เอาออก) |

---

## 5. `POST /api/v1/employer/job-postings/{jobPosting}/submit` — ส่งประกาศเข้าคิวตรวจสอบ (ปุ่มลัด)

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (บริษัทต้องมีสถานะ `approved` เท่านั้น)
- **ผู้รับผิดชอบ:** BE-2 / FE-2
- **เงื่อนไข:** ประกาศงานต้องอยู่ในสถานะ `draft` หรือ `rejected` และมีข้อมูลครบเกณฑ์ส่งอนุมัติ (`job_role` ยัง `approved`, ทักษะ `1–15` รายการที่ `approved` ทั้งหมด, มี `is_required = true` อย่างน้อย 1 ทักษะ, และ `expires_at` เป็นค่าว่างหรือยังไม่หมดอายุ)

### Request Body

ไม่มี (ส่ง POST เปล่าได้)

### Success Response (`200 OK`)

```json
{
  "data": { "...": "EmployerJobPostingDetail (status = pending, rejection_reason = null)" },
  "message": "ส่งประกาศงานเพื่อรอการตรวจสอบเรียบร้อยแล้ว"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `403` | `FORBIDDEN` | บริษัทของผู้ประกอบการยังไม่ได้รับการอนุมัติจากผู้ดูแลระบบ (`pending` / `rejected`) |
| `404` | `NOT_FOUND` | ไม่พบประกาศงาน หรือเป็นประกาศของบริษัทอื่น |
| `409` | `CONFLICT` | สถานะปัจจุบันไม่ใช่ `draft` หรือ `rejected` (เช่น ส่งไปแล้ว, เผยแพร่อยู่, หรือปิดรับสมัครแล้ว) |
| `422` | `VALIDATION_ERROR` | ข้อมูลในฉบับร่างยังไม่ครบตามเกณฑ์ส่งอนุมัติ (เช่น ยังไม่ได้เพิ่มทักษะจำเป็น, ทักษะเดิมถูกปิดใช้งาน, หรือวันหมดเขตเลยไปแล้ว) |

---

## 6. `POST /api/v1/employer/job-postings/{jobPosting}/withdraw` — ดึงประกาศที่รอตรวจกลับเป็นฉบับร่าง

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (บริษัทสถานะ `approved` หรือ `pending`)
- **ผู้รับผิดชอบ:** BE-2 / FE-2
- **เงื่อนไข:** ประกาศงานต้องอยู่ในสถานะ `pending` เท่านั้น → เปลี่ยนเป็น `draft` และล้าง `submitted_at = null`

### Request Body

ไม่มี (ส่ง POST เปล่าได้)

### Success Response (`200 OK`)

```json
{
  "data": { "...": "EmployerJobPostingDetail (status = draft, submitted_at = null)" },
  "message": "ดึงประกาศงานกลับมาเป็นฉบับร่างเรียบร้อยแล้ว"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `403` | `FORBIDDEN` | บริษัทมีสถานะ `rejected` |
| `404` | `NOT_FOUND` | ไม่พบประกาศงาน หรือเป็นประกาศของบริษัทอื่น |
| `409` | `CONFLICT` | ประกาศงานไม่ได้อยู่ในสถานะ `pending` (เช่น Admin เพิ่งอนุมัติหรือปฏิเสธไปแล้ว) |

---

## 7. `POST /api/v1/employer/job-postings/{jobPosting}/close` — ปิดรับสมัครประกาศงาน

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (บริษัทสถานะ `approved`)
- **ผู้รับผิดชอบ:** BE-2 / FE-2
- **เงื่อนไข:** ประกาศงานต้องอยู่ในสถานะ `approved` เท่านั้น → เปลี่ยนเป็น `closed` และตั้ง `closed_at = now()` (ยังคงนับอยู่ในสถิติทักษะตลาดแรงงาน ไม่ต้องคำนวณสถิติใหม่)

### Request Body

ไม่มี (ส่ง POST เปล่าได้)

### Success Response (`200 OK`)

```json
{
  "data": { "...": "EmployerJobPostingDetail (status = closed, closed_at = ISO-8601)" },
  "message": "ปิดรับสมัครประกาศงานเรียบร้อยแล้ว"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `403` | `FORBIDDEN` | บริษัทมีสถานะ `rejected` หรือยังไม่ได้รับอนุมัติ |
| `404` | `NOT_FOUND` | ไม่พบประกาศงาน หรือเป็นประกาศของบริษัทอื่น |
| `409` | `CONFLICT` | ประกาศงานไม่ได้อยู่ในสถานะ `approved` |

---

## 8. `DELETE /api/v1/employer/job-postings/{jobPosting}` — ลบประกาศงาน (Soft Delete)

- **สิทธิ์การเข้าถึง:** `Role: employer` + `RequireSpaSession` (เฉพาะประกาศของบริษัทตนเอง ทุกสถานะบริษัท)
- **ผู้รับผิดชอบ:** BE-2 / FE-2
- **ผลลัพธ์ฝั่ง Server:**
  - ทำ Soft Delete (`$jobPosting->delete()`) ภายใต้ `DB::transaction()` + `lockForUpdate()`
  - หากประกาศที่ลบเคยถูกนับในสถิติ (`status IN ('approved', 'closed')` และ `approved_at IS NOT NULL`) ให้เรียก `defer(fn () => app(RecalculateJobRoleStats::class)->execute($jobRoleId))`

### Success Response (`200 OK`)

```json
{
  "data": null,
  "message": "ลบประกาศงานเรียบร้อยแล้ว"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `401` | `UNAUTHENTICATED` | ยังไม่ได้เข้าสู่ระบบ |
| `404` | `NOT_FOUND` | ไม่พบประกาศงาน หรือเป็นประกาศของบริษัทอื่น |
| `419` | `CSRF_MISMATCH` | CSRF Token หมดอายุหรือไม่ถูกต้อง |
