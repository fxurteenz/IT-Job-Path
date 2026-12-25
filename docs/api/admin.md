# Admin Portal API (การจัดการระบบหลังบ้าน ข้อมูลกลาง/คำพ้อง และ Post-Moderation)

> สถานะสัญญา: `Agreed`

เอกสารนี้กำหนดสัญญากลางระหว่างทีม **Backend (BE)** และ **Frontend (FE)** สำหรับระบบผู้ดูแลระบบทั้งหมดภายใต้ `/api/v1/admin/*` ตามมาตรฐานใน [`README.md`](./README.md)

---

## ข้อตกลงพฤติกรรมระบบร่วมกัน (BE & FE Flow Agreement)

1. **การยืนยันตัวตนและสิทธิ์การเข้าถึง:**
   - ทุก Endpoint อยู่ภายใต้ Middleware `auth:sanctum` และ `role:admin` (Guest ได้ `401 UNAUTHENTICATED`, ผู้ใช้บทบาทอื่นได้ `403 FORBIDDEN`)
   - ทุก Endpoint ที่เปลี่ยนแปลงข้อมูล (`POST`, `PUT`, `DELETE`) ต้องครอบด้วย Middleware `RequireSpaSession` และเรียกผ่าน `resources/js/api/client.js`
2. **แนวคิด Post-Moderation (ไม่บล็อกก่อนเผยแพร่ แต่ดูแลย้อนหลังได้):**
   - **บริษัทผู้ประกอบการ (`companies`):** เมื่อสมัครสมาชิกจะมีสถานะ `approved` (ใช้งานปกติ) ทันที ไม่มีคิว `pending` — Admin สามารถกด **ระงับบริษัท (`suspend`)** เมื่อพบบัญชีปลอม/สแปม (ถอดถอนประกาศที่เปิดอยู่และตัดประกาศทั้งหมดของบริษัทนั้นออกจากสถิติทันที) และกด **ปลดระงับ (`restore`)** กลับได้
   - **ประกาศงาน (`job_postings`):** ซ่อนฉบับร่าง (`draft`) ของผู้ประกอบการออกจากสายตา Admin ทั้งหมด (แสดงเฉพาะ `approved`, `closed`, `rejected` และหากเรียกดู `draft` รายตัวให้ตอบ `404`) — Admin มีปุ่ม **ถอดถอนประกาศ (`reject`)** พร้อมระบุเหตุผล เพื่อตัดประกาศสแปม/ผิดกติกาออกจากหน้าเว็บและสถิติทันที
3. **ระบบข้อมูลกลาง (Canonical Master Data) และคำพ้องความหมาย (Keywords / Aliases):**
   - ทั้งตาราง `skills` และ `job_roles` แบ่งข้อมูลออกเป็น 3 กลุ่มตาม `status` และ `canonical_id` (เก็บความสัมพันธ์แบบ **1 ระดับ** ไม่ซ้อนหลายชั้น):
     - **รายการกลาง (`canonical`):** `status = approved` และ `canonical_id = null` (มีหมวดหมู่ `category` เสมอ และเป็นตัวแทนที่ใช้แสดงในหน้าสถิติ `/job-roles`)
     - **คำพ้อง / คีย์เวิร์ด (`keyword`):** `status = approved` และ `canonical_id = <รหัสรายการกลาง>` (ประกาศงานที่ใช้คำนี้ยังคงแสดงคำดิบตามที่ผู้ประกอบการพิมพ์ แต่เวลานับสถิติจะยุบรวมเข้ากับ `canonical_id` อัตโนมัติ)
     - **คำใหม่รอจัดกลุ่ม (`unmapped`):** `status = pending` และ `canonical_id = null` (`category_id = null` เกิดจากผู้ประกอบการพิมพ์คำใหม่ที่ยังไม่มีในระบบตอนลงประกาศงาน)
   - **กติกาการนับเข้าสถิติ (`is_counted_in_stats`):** ประกาศงานจะถูกนับเข้าตารางสถิติรายเดือนก็ต่อเมื่อ **(ก)** สถานะประกาศเป็น `approved` หรือ `closed` ที่มี `approved_at !== null`, **(ข)** บริษัทมีสถานะ `approved` (ไม่ถูกระงับ), **(ค)** มีทักษะอย่างน้อย 1 รายการ, และ **(ง)** ทั้งตำแหน่งงานและทักษะ **ทุกรายการ** ในประกาศนั้นเป็นรายการกลางหรือคำพ้องที่จัดกลุ่มเสร็จแล้ว (`status = approved` และไม่ถูก Soft Delete) — หากมีแม้แต่ 1 คำที่ยังเป็น `pending` ระบบจะพักประกาศนั้นไว้ก่อน (แสดงบน Job Board ปกติแต่ยังไม่นับเข้าสถิติ) จนกว่า Admin จะจัดกลุ่มครบ
   - **การซ่อน `slug` จากฟอร์ม Admin:** Admin ไม่ต้องกรอก `slug` ในทุกฟอร์ม ระบบหลังบ้านสร้าง `slug` ที่ไม่ซ้ำให้อัตโนมัติ 100% (ใช้ `Str::slug($name)` สำหรับภาษาอังกฤษ หรือ fallback `<prefix>-<ulid>` สำหรับภาษาไทย)
4. **การอัปเดตสถิติและการล้าง Cache หน้าแรก:**
   - ทุก Action ของ Admin ที่ส่งผลต่อการนับสถิติหรือจำนวนข้อมูลหน้าบ้าน ต้องเรียก `defer(fn () => app(RecalculateJobRoleStats::class)->execute(...))` สำหรับ Job Role ที่กระทบ และสั่ง `Cache::forget('public_overview')` ทันที

---

## 1. Dashboard & Analytics

### 1.1 `GET /api/v1/admin/overview` — ภาพรวมระบบและรายการด่วนสำหรับผู้ดูแลระบบ

- **สิทธิ์การเข้าถึง:** `Role: admin`
- **ผู้รับผิดชอบ:** BE-2 / FE-1

#### Success Response (`200 OK`)

> FE สามารถคัดลอก JSON ก้อนนี้ไปใช้ใน `resources/js/mocks/admin.json` (`overview`) ได้โดยตรง

```json
{
  "data": {
    "queues": {
      "unmapped_skills_count": 3,
      "unmapped_job_roles_count": 1,
      "postings_pending_mapping_count": 2
    },
    "totals": {
      "published_postings_count": 48,
      "active_companies_count": 12,
      "suspended_companies_count": 1,
      "canonical_job_roles_count": 14,
      "canonical_skills_count": 32
    },
    "recent_unmapped_skills": [
      {
        "id": 105,
        "name": "Laravel 13",
        "postings_count": 2,
        "requested_by_company": "บริษัท เทคคอร์ป (ประเทศไทย) จำกัด",
        "created_at": "2026-12-24T10:15:00+07:00"
      }
    ],
    "recent_unmapped_job_roles": [
      {
        "id": 45,
        "name": "AI Prompt Engineer",
        "postings_count": 1,
        "requested_by_company": "บริษัท สยาม ฟินเทค โซลูชันส์ จำกัด",
        "created_at": "2026-12-24T09:40:00+07:00"
      }
    ],
    "recent_companies": [
      {
        "id": 15,
        "name": "บริษัท ลานนา คลาวด์ เซอร์วิส จำกัด",
        "contact_email": "hr@lannacloud.local",
        "status": {
          "value": "approved",
          "label": "อนุมัติแล้ว"
        },
        "published_postings_count": 3,
        "created_at": "2026-12-23T16:20:00+07:00"
      }
    ],
    "recent_job_postings": [
      {
        "id": 210,
        "title": "Backend Developer (Laravel)",
        "company_name": "บริษัท เทคคอร์ป (ประเทศไทย) จำกัด",
        "job_role_name": "Backend Developer",
        "status": {
          "value": "approved",
          "label": "เผยแพร่แล้ว"
        },
        "is_counted_in_stats": false,
        "approved_at": "2026-12-24T10:15:00+07:00"
      }
    ]
  }
}
```

> หมายเหตุ: `recent_*` แต่ละชุดส่งสูงสุด `5` รายการล่าสุด เรียงตามเวลาล่าสุดลงมา (`created_at DESC` หรือ `approved_at DESC`)

---

### 1.2 `POST /api/v1/admin/stats/recalculate` — คำนวณสถิติความต้องการทักษะใหม่

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **ผู้รับผิดชอบ:** BE-1 / FE-1

#### Request Body

```json
{
  "job_role_id": null
}
```

| ชื่อฟิลด์ | ชนิด | จำเป็น | กฎการตรวจสอบ | คำอธิบาย |
|---|---|---|---|---|
| `job_role_id` | `int\|null` | ไม่ | `nullable`, `integer`, `exists:job_roles,id` (ต้องเป็นรายการกลาง `canonical_id IS NULL`) | ถ้าระบุจะคำนวณเฉพาะตำแหน่งงานกลางนั้น ถ้าไม่ส่งหรือส่ง `null` จะคำนวณใหม่ทั้งระบบ |

#### Success Response (`200 OK`)

```json
{
  "data": {
    "scope": "all",
    "job_role_id": null,
    "recalculated_at": "2026-12-24T11:00:00+07:00"
  },
  "message": "คำนวณสถิติความต้องการทักษะใหม่ทั้งหมดเรียบร้อยแล้ว"
}
```

---

## 2. Companies (การดูแลและระงับบริษัทผู้ประกอบการ — Post-Moderation)

### 2.1 `GET /api/v1/admin/companies` — รายการบริษัททั้งหมด

- **สิทธิ์การเข้าถึง:** `Role: admin`
- **ผู้รับผิดชอบ:** BE-1 / FE-1

#### Query Parameters

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `status` | `string` | ไม่ | — | กรองสถานะ: `approved` (ใช้งานปกติ), `rejected` (ถูกระงับ) |
| `q` | `string` | ไม่ | — | ค้นหาจากชื่อบริษัท (`name`), เลขผู้เสียภาษี (`tax_id`), หรืออีเมลผู้ติดต่อ |
| `page` | `int` | ไม่ | `1` | หน้าที่ต้องการ |
| `per_page` | `int` | ไม่ | `15` | จำนวนต่อหน้า (1–50) |

#### Success Response (`200 OK`)

```json
{
  "data": [
    {
      "id": 1,
      "name": "บริษัท เทคคอร์ป (ประเทศไทย) จำกัด",
      "slug": "techcorp-thailand",
      "contact_name": "ฝ่ายทรัพยากรบุคคล เทคคอร์ป",
      "contact_email": "hr@techcorp.local",
      "contact_phone": "02-000-1234",
      "website": "https://techcorp.example.com",
      "status": {
        "value": "approved",
        "label": "อนุมัติแล้ว"
      },
      "published_postings_count": 4,
      "total_postings_count": 6,
      "rejection_reason": null,
      "reviewed_at": null,
      "created_at": "2026-12-01T09:00:00+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 13,
    "last_page": 1,
    "status_counts": {
      "all": 13,
      "approved": 12,
      "rejected": 1
    }
  },
  "links": {
    "first": "http://localhost:8000/api/v1/admin/companies?page=1",
    "last": "http://localhost:8000/api/v1/admin/companies?page=1",
    "prev": null,
    "next": null
  }
}
```

> หมายเหตุ: `total_postings_count` ไม่นับรวมฉบับร่าง (`draft`) ของผู้ประกอบการ

---

### 2.2 `GET /api/v1/admin/companies/{company}` — รายละเอียดบริษัทและจำนวนประกาศงาน

- **สิทธิ์การเข้าถึง:** `Role: admin`
- **ผู้รับผิดชอบ:** BE-1 / FE-1

#### Success Response (`200 OK`)

```json
{
  "data": {
    "id": 1,
    "name": "บริษัท เทคคอร์ป (ประเทศไทย) จำกัด",
    "slug": "techcorp-thailand",
    "tax_id": "0105560000123",
    "description": "บริษัทพัฒนาซอฟต์แวร์และโซลูชันดิจิทัลสำหรับองค์กร",
    "website": "https://techcorp.example.com",
    "contact_phone": "02-000-1234",
    "contact_user": {
      "id": 2,
      "name": "ฝ่ายทรัพยากรบุคคล เทคคอร์ป",
      "email": "hr@techcorp.local"
    },
    "status": {
      "value": "approved",
      "label": "อนุมัติแล้ว"
    },
    "postings_summary": {
      "published_postings_count": 4,
      "closed_postings_count": 2,
      "rejected_postings_count": 0
    },
    "rejection_reason": null,
    "reviewed_by_name": null,
    "reviewed_at": null,
    "created_at": "2026-12-01T09:00:00+07:00",
    "updated_at": "2026-12-01T09:00:00+07:00"
  }
}
```

---

### 2.3 `POST /api/v1/admin/companies/{company}/suspend` — ระงับบริษัทและตัดประกาศออกจากหน้าเว็บ/สถิติ

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **ผู้รับผิดชอบ:** BE-1 / FE-1
- **ผลลัพธ์ฝั่ง Server (`DB::transaction` + `lockForUpdate`):**
  1. ตรวจว่าบริษัทอยู่ในสถานะ `approved` (หากเป็น `rejected` อยู่แล้วตอบ `409 CONFLICT`)
  2. เปลี่ยนสถานะบริษัทเป็น `rejected`, บันทึก `rejection_reason`, `reviewed_by = $admin->id`, `reviewed_at = now()`
  3. ถอดถอนประกาศงานที่เปิดอยู่ทั้งหมดของบริษัท (`where('status', Approved)`) เป็น `status = rejected`, `approved_at = null`, `reviewed_by = $admin->id`, `rejection_reason = "บริษัทถูกระงับการใช้งาน: " . $reason`
  4. คำนวณสถิติใหม่ (`defer(RecalculateJobRoleStats)`) สำหรับทุก `job_role_id` ที่บริษัทนี้เคยมีประกาศ (รวมถึงประกาศ `closed` ของบริษัทที่ถูกระงับจะไม่ถูกนับในสถิติด้วย) และล้าง Cache `public_overview`

#### Request Body (`RejectReasonRequest`)

```json
{
  "rejection_reason": "ตรวจพบข้อมูลบริษัทไม่ถูกต้องและมีการลงประกาศสแปมซ้ำหลายรายการ"
}
```

| ชื่อฟิลด์ | ชนิด | จำเป็น | กฎการตรวจสอบ |
|---|---|---|---|
| `rejection_reason` | `string` | ใช่ | `required`, `string`, `max:1000` |

#### Success Response (`200 OK`)

```json
{
  "data": {
    "company": {
      "id": 1,
      "status": {
        "value": "rejected",
        "label": "ไม่อนุมัติ"
      },
      "rejection_reason": "ตรวจพบข้อมูลบริษัทไม่ถูกต้องและมีการลงประกาศสแปมซ้ำหลายรายการ",
      "reviewed_at": "2026-12-24T11:30:00+07:00"
    },
    "unpublished_postings_count": 4
  },
  "message": "ระงับการใช้งานบริษัทและถอดถอนประกาศงานที่เผยแพร่อยู่ 4 รายการเรียบร้อยแล้ว"
}
```

#### Error Cases

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `404` | `NOT_FOUND` | ไม่พบบริษัท |
| `409` | `CONFLICT` | บริษัทถูกระงับอยู่แล้ว |
| `422` | `VALIDATION_ERROR` | ไม่ได้กรอก `rejection_reason` |

---

### 2.4 `POST /api/v1/admin/companies/{company}/restore` — ปลดระงับบริษัทกลับมาใช้งานปกติ

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **ผู้รับผิดชอบ:** BE-1 / FE-1
- **ผลลัพธ์ฝั่ง Server:** เปลี่ยนสถานะจาก `rejected` → `approved`, ล้าง `rejection_reason = null`, บันทึก `reviewed_by`, `reviewed_at`, คำนวณสถิติใหม่ (กรณีมีประกาศ `closed` เดิมที่ถูกต้อง) และล้าง Cache `public_overview` *(ส่วนประกาศที่เคยถูกถอดถอนเป็น `rejected` ให้ผู้ประกอบการตรวจสอบและกดเผยแพร่ใหม่เอง)*

#### Request Body

ไม่มี (ส่ง POST เปล่าได้)

#### Success Response (`200 OK`)

```json
{
  "data": {
    "id": 1,
    "status": {
      "value": "approved",
      "label": "อนุมัติแล้ว"
    },
    "rejection_reason": null,
    "reviewed_at": "2026-12-24T11:45:00+07:00"
  },
  "message": "ปลดระงับการใช้งานบริษัทเรียบร้อยแล้ว"
}
```

#### Error Cases

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `409` | `CONFLICT` | บริษัทอยู่ในสถานะใช้งานปกติ (`approved`) อยู่แล้ว |

---

## 3. Job Postings (การตรวจสอบและถอดถอนประกาศงานย้อนหลัง)

### 3.1 `GET /api/v1/admin/job-postings` — รายการประกาศงาน (ไม่รวมฉบับร่าง `draft`)

- **สิทธิ์การเข้าถึง:** `Role: admin`
- **ผู้รับผิดชอบ:** BE-1 / FE-1

#### Query Parameters

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `status` | `string` | ไม่ | — | กรองสถานะ: `approved`, `closed`, `rejected` (ไม่อนุญาต `draft`) |
| `company_id` | `int` | ไม่ | — | กรองเฉพาะบริษัท |
| `job_role_id` | `int` | ไม่ | — | กรองตามรายการกลางของตำแหน่งงาน (รวมโพสต์ที่ใช้คำพ้องของตำแหน่งนั้นด้วย) |
| `mapping` | `string` | ไม่ | — | `counted` (นับเข้าสถิติแล้ว), `pending_mapping` (มีคำใหม่รอ Admin จัดกลุ่ม) |
| `q` | `string` | ไม่ | — | ค้นหาจากชื่อประกาศ (`title`) หรือชื่อบริษัท |
| `page` | `int` | ไม่ | `1` | หน้าที่ต้องการ |
| `per_page` | `int` | ไม่ | `15` | จำนวนต่อหน้า (1–50) |

#### Success Response (`200 OK`)

```json
{
  "data": [
    {
      "id": 210,
      "title": "Backend Developer (Laravel)",
      "company": {
        "id": 1,
        "name": "บริษัท เทคคอร์ป (ประเทศไทย) จำกัด",
        "status": {
          "value": "approved",
          "label": "อนุมัติแล้ว"
        }
      },
      "job_role": {
        "id": 1,
        "display_name": "Backend Developer",
        "canonical_name": "Backend Developer",
        "is_mapped": true
      },
      "employment_type": {
        "value": "full_time",
        "label": "งานประจำ (Full-time)"
      },
      "work_mode": {
        "value": "hybrid",
        "label": "ไฮบริด (Hybrid)"
      },
      "skills_count": 4,
      "unmapped_skills_count": 1,
      "is_counted_in_stats": false,
      "status": {
        "value": "approved",
        "label": "เผยแพร่แล้ว"
      },
      "is_expired": false,
      "rejection_reason": null,
      "approved_at": "2026-12-24T10:15:00+07:00",
      "closed_at": null,
      "expires_at": "2027-02-28T23:59:59+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 52,
    "last_page": 4,
    "status_counts": {
      "all": 52,
      "approved": 48,
      "closed": 3,
      "rejected": 1
    }
  },
  "links": {
    "first": "http://localhost:8000/api/v1/admin/job-postings?page=1",
    "last": "http://localhost:8000/api/v1/admin/job-postings?page=4",
    "prev": null,
    "next": "http://localhost:8000/api/v1/admin/job-postings?page=2"
  }
}
```

---

### 3.2 `GET /api/v1/admin/job-postings/{jobPosting}` — รายละเอียดประกาศงานครบทุกฟิลด์

- **สิทธิ์การเข้าถึง:** `Role: admin` (หากประกาศเป็น `draft` หรือถูกลบ ให้ตอบ `404 NOT_FOUND`)
- **ผู้รับผิดชอบ:** BE-1 / FE-1

#### Success Response (`200 OK`)

```json
{
  "data": {
    "id": 210,
    "title": "Backend Developer (Laravel)",
    "description": "พัฒนาและดูแลระบบ API ด้วย Laravel 13 และ MySQL\n\nวิธีสมัครงาน: ส่งเรซูเม่มาที่ hr@techcorp.local",
    "company": {
      "id": 1,
      "name": "บริษัท เทคคอร์ป (ประเทศไทย) จำกัด",
      "contact_email": "hr@techcorp.local",
      "status": {
        "value": "approved",
        "label": "อนุมัติแล้ว"
      }
    },
    "job_role": {
      "id": 1,
      "display_name": "Backend Developer",
      "canonical_id": 1,
      "canonical_name": "Backend Developer",
      "category_name": "เทคโนโลยีสารสนเทศและดิจิทัล",
      "is_mapped": true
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
    "skills": [
      {
        "skill_id": 2,
        "display_name": "SQL และฐานข้อมูลเชิงสัมพันธ์",
        "canonical_id": 2,
        "canonical_name": "SQL และฐานข้อมูลเชิงสัมพันธ์",
        "is_mapped": true,
        "required_level": {
          "value": 3,
          "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง"
        },
        "is_required": true
      },
      {
        "skill_id": 105,
        "display_name": "Laravel 13",
        "canonical_id": null,
        "canonical_name": null,
        "is_mapped": false,
        "required_level": {
          "value": 3,
          "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง"
        },
        "is_required": true
      }
    ],
    "is_counted_in_stats": false,
    "status": {
      "value": "approved",
      "label": "เผยแพร่แล้ว"
    },
    "is_expired": false,
    "rejection_reason": null,
    "reviewed_by_name": null,
    "approved_at": "2026-12-24T10:15:00+07:00",
    "closed_at": null,
    "expires_at": "2027-02-28T23:59:59+07:00",
    "created_at": "2026-12-24T10:15:00+07:00"
  }
}
```

---

### 3.3 `POST /api/v1/admin/job-postings/{jobPosting}/reject` — ถอดถอนประกาศงานออกจากหน้าเว็บและสถิติ

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **ผู้รับผิดชอบ:** BE-1 / FE-1
- **เงื่อนไข:** ถอดถอนได้ทั้งประกาศที่ `approved` และ `closed` (ป้องกันผู้ประกอบการโพสต์สแปมแล้วกด `close` ทันทีเพื่อค้างข้อมูลในสถิติ) → ตั้ง `status = rejected`, `rejection_reason`, `reviewed_by = $admin->id`, ล้าง `approved_at = null`, เรียก `defer(RecalculateJobRoleStats)` และล้าง Cache `public_overview`

#### Request Body (`RejectReasonRequest`)

```json
{
  "rejection_reason": "เนื้อหาประกาศงานไม่ชัดเจนและไม่เกี่ยวข้องกับการรับสมัครงานจริง"
}
```

#### Success Response (`200 OK`)

```json
{
  "data": {
    "id": 210,
    "status": {
      "value": "rejected",
      "label": "ไม่อนุมัติ"
    },
    "is_counted_in_stats": false,
    "rejection_reason": "เนื้อหาประกาศงานไม่ชัดเจนและไม่เกี่ยวข้องกับการรับสมัครงานจริง"
  },
  "message": "ถอดถอนประกาศงานและตัดออกจากสถิติเรียบร้อยแล้ว"
}
```

#### Error Cases

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `404` | `NOT_FOUND` | ไม่พบประกาศงาน หรือเป็นฉบับร่าง (`draft`) |
| `409` | `CONFLICT` | ประกาศงานถูกถอดถอน (`rejected`) อยู่แล้ว |
| `422` | `VALIDATION_ERROR` | ไม่ได้กรอก `rejection_reason` |

---

## 4. Skill Categories & Skills (หมวดหมู่ทักษะ ข้อมูลกลางทักษะ และคำพ้อง)

### 4.1 `GET /api/v1/admin/skill-categories` — รายการหมวดหมู่ทักษะ (ไม่แบ่งหน้า)

- **สิทธิ์การเข้าถึง:** `Role: admin`
- **ผู้รับผิดชอบ:** BE-2 / FE-2
- **การเรียงลำดับ:** `sort_order ASC`, `name ASC`

#### Success Response (`200 OK`)

```json
{
  "data": [
    {
      "id": 1,
      "name": "การพัฒนาซอฟต์แวร์และระบบ",
      "slug": "software-development",
      "sort_order": 1,
      "canonical_skills_count": 12
    }
  ]
}
```

### 4.2 `POST /api/v1/admin/skill-categories` & `PUT /api/v1/admin/skill-categories/{skillCategory}`

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **Request Body (`SaveCategoryRequest` — ไม่ต้องส่ง `slug`):**

```json
{
  "name": "ความปลอดภัยไซเบอร์และเครือข่าย",
  "sort_order": 7
}
```

| ชื่อฟิลด์ | ชนิด | จำเป็น | กฎการตรวจสอบ |
|---|---|---|---|
| `name` | `string` | ใช่ | `required`, `string`, `max:255`, `unique:skill_categories,name` (ยกเว้น ID ตัวเองตอน `PUT`) |
| `sort_order` | `int` | ไม่ | `nullable`, `integer`, `min:0`, `max:9999` (ถ้าไม่ส่ง ตอนสร้างจะตั้งเป็น `max(sort_order) + 1`) |

- **Success Response (`201 Created` / `200 OK`):** คืน Object หมวดหมู่พร้อม `message`

### 4.3 `DELETE /api/v1/admin/skill-categories/{skillCategory}`

- **เงื่อนไข:** หากยังมีแถวใน `skills` ผูกอยู่กับหมวดหมู่นี้ (ตรวจรวม `withTrashed()` ตาม Foreign Key `restrictOnDelete`) ให้ตอบ **`409 CONFLICT`** (`"ไม่สามารถลบหมวดหมู่ที่ยังมีทักษะผูกอยู่ได้ กรุณาย้ายหมวดหมู่ของทักษะก่อน"`)
- **Success Response (`200 OK`):** `{ "data": null, "message": "ลบหมวดหมู่ทักษะเรียบร้อยแล้ว" }`

---

### 4.4 `GET /api/v1/admin/skills` — รายการทักษะกลาง (พร้อมคำพ้อง) หรือคิวคำใหม่รอจัดกลุ่ม

- **สิทธิ์การเข้าถึง:** `Role: admin`
- **ผู้รับผิดชอบ:** BE-2 / FE-2

#### Query Parameters

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `group` | `string` | ไม่ | `canonical` | `canonical` = รายการกลางที่พร้อมใช้งาน (`status = approved`, `canonical_id IS NULL`) / `unmapped` = คำใหม่รอจัดกลุ่ม (`status = pending`) |
| `category_id` | `int` | ไม่ | — | กรองตามรหัสหมวดหมู่ (ใช้กับ `group = canonical`) |
| `q` | `string` | ไม่ | — | ค้นหาชื่อรายการกลาง **และค้นลึกไปถึงชื่อคำพ้อง (`keywords`)** ในกลุ่มด้วย |
| `page` | `int` | ไม่ | `1` | หน้าที่ต้องการ |
| `per_page` | `int` | ไม่ | `15` | จำนวนต่อหน้า (1–50) |

#### Success Response (`200 OK` — กรณี `group = canonical`)

```json
{
  "data": [
    {
      "id": 5,
      "name": "JavaScript",
      "slug": "javascript",
      "description": "การพัฒนาโปรแกรมด้วยภาษา JavaScript ทั้งฝั่ง Frontend และ Backend",
      "category": {
        "id": 1,
        "name": "การพัฒนาซอฟต์แวร์และระบบ"
      },
      "keywords": [
        { "id": 42, "name": "JS", "postings_count": 6 },
        { "id": 43, "name": "ECMAScript", "postings_count": 1 }
      ],
      "direct_postings_count": 18,
      "total_postings_count": 25,
      "created_at": "2026-12-01T09:00:00+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 32,
    "last_page": 3,
    "group_counts": {
      "canonical": 32,
      "unmapped": 3
    }
  },
  "links": {
    "first": "http://localhost:8000/api/v1/admin/skills?page=1",
    "last": "http://localhost:8000/api/v1/admin/skills?page=3",
    "prev": null,
    "next": "http://localhost:8000/api/v1/admin/skills?page=2"
  }
}
```

#### Success Response (`200 OK` — กรณี `group = unmapped`)

```json
{
  "data": [
    {
      "id": 105,
      "name": "Laravel 13",
      "postings_count": 2,
      "requested_by": {
        "user_name": "ฝ่ายทรัพยากรบุคคล เทคคอร์ป",
        "company_name": "บริษัท เทคคอร์ป (ประเทศไทย) จำกัด"
      },
      "created_at": "2026-12-24T10:15:00+07:00"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 3,
    "last_page": 1,
    "group_counts": {
      "canonical": 32,
      "unmapped": 3
    }
  },
  "links": {
    "first": "http://localhost:8000/api/v1/admin/skills?group=unmapped&page=1",
    "last": "http://localhost:8000/api/v1/admin/skills?group=unmapped&page=1",
    "prev": null,
    "next": null
  }
}
```

---

### 4.5 `POST /api/v1/admin/skills` & `PUT /api/v1/admin/skills/{skill}` — สร้าง/แก้ไขรายการกลางทักษะ

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **ผลลัพธ์ฝั่ง Server:** สร้างหรือแก้ไขรายการกลาง (`status = approved`, `canonical_id = null`, สร้าง `slug` อัตโนมัติ) — ตอน `POST` สามารถส่ง `keywords` เริ่มต้นมาพร้อมกันได้เลย

#### Request Body (`SaveSkillRequest`)

```json
{
  "name": "TypeScript",
  "skill_category_id": 1,
  "description": "การเขียนโปรแกรมเชิงชนิดข้อมูล (Static Typing) บนระบบนิเวศ JavaScript",
  "keywords": ["TS"]
}
```

| ชื่อฟิลด์ | ชนิด | จำเป็น | กฎการตรวจสอบ |
|---|---|---|---|
| `name` | `string` | ใช่ | `required`, `string`, `max:255`, `unique:skills,name` (ยกเว้น ID ตัวเองตอน `PUT`) |
| `skill_category_id` | `int` | ใช่ | `required`, `integer`, `exists:skill_categories,id` |
| `description` | `string\|null` | ไม่ | `nullable`, `string`, `max:2000` |
| `keywords` | `array` | ไม่ (เฉพาะ `POST`) | `nullable`, `array`, `max:20`; แต่ละคำ `string`, `max:255`, `distinct`, ไม่ซ้ำใน `skills.name` |

---

### 4.6 `DELETE /api/v1/admin/skills/{skill}` — ปิดใช้งานรายการกลางทักษะ (Soft Delete)

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **ผลลัพธ์ฝั่ง Server:** ทำ Soft Delete รายการกลางและคำพ้องทั้งหมดที่ชี้มาหา `canonical_id = $skill->id` (โพสต์เก่าบน Job Board ยังเปิดดูคำเดิมได้ผ่าน `withTrashed()` แต่จะไม่ขึ้นในตัวเลือกใหม่และไม่นับในสถิติอีก) พร้อมเรียก `defer(RecalculateJobRoleStats)` และล้าง Cache `public_overview`
- **Success Response (`200 OK`):** `{ "data": null, "message": "ลบรายการทักษะเรียบร้อยแล้ว" }`

---

### 4.7 `POST /api/v1/admin/skills/{skill}/map` — จัดกลุ่มคำใหม่ (หรือยุบรวมรายการกลางเข้าด้วยกัน)

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **รองรับ 2 โหมด (`mode`):**
  1. `"promote_canonical"` — ตั้งคำใหม่ (`unmapped`) ให้กลายเป็น **รายการกลางใหม่** (บังคับเลือก `skill_category_id`, แก้ `name` และ `description` ได้)
  2. `"map_keyword"` — ผูกคำใหม่ (`unmapped`) **หรือยุบรวมรายการกลางอื่น** ให้กลายเป็น **คำพ้อง (Keyword)** ของรายการกลางปลายทาง (`canonical_id`) — หากต้นทางเคยมีคำพ้องลูกอยู่ ระบบจะย้ายลูกทั้งหมดไปชี้ `canonical_id` ปลายทางให้อัตโนมัติ (ไม่ซ้อน 2 ชั้น)
- **หลังดำเนินการ:** คำนวณสถิติใหม่ (`defer(RecalculateJobRoleStats)`) ของทุก Job Role ในประกาศที่เกี่ยวข้อง (โพสต์ที่จัดกลุ่มครบทุกคำแล้วจะถูกดึงเข้าสถิติทันที) และล้าง Cache `public_overview`

#### Request Body ตัวอย่าง (โหมด 1: ตั้งเป็นรายการกลางใหม่)

```json
{
  "mode": "promote_canonical",
  "name": "Laravel Framework",
  "skill_category_id": 1,
  "description": "การพัฒนาเว็บแอปพลิเคชันและ REST API ด้วย PHP Laravel"
}
```

#### Request Body ตัวอย่าง (โหมด 2: ผูกเป็นคำพ้องของรายการกลางที่มีอยู่)

```json
{
  "mode": "map_keyword",
  "canonical_id": 3
}
```

#### Success Response (`200 OK`)

```json
{
  "data": {
    "id": 3,
    "name": "PHP และ Laravel Framework",
    "keywords": [
      { "id": 105, "name": "Laravel 13", "postings_count": 2 }
    ]
  },
  "message": "จัดกลุ่มคำพ้องเข้ากับ 'PHP และ Laravel Framework' เรียบร้อยแล้ว"
}
```

---

### 4.8 การจัดการคำพ้องและการสลับชื่อหลักของกลุ่มทักษะ

- **`POST /api/v1/admin/skills/{skill}/keywords`** — เพิ่มคำพ้องใหม่ให้รายการกลาง `{skill}` โดยตรง
  - Request Body: `{ "name": "JS" }` (`required`, `string`, `max:255`, `unique:skills,name`)
  - Success (`201 Created`): คืนข้อมูลรายการกลางล่าสุดพร้อมรายการ `keywords`
- **`DELETE /api/v1/admin/skills/{skill}/keywords/{keyword}`** — ลบหรือถอดคำพ้องออกจากกลุ่ม
  - หากคำพ้องนั้น **ไม่มีประกาศงานใดใช้งานอยู่** → ลบแถวออกทันที
  - หากคำพ้องนั้น **มีประกาศงานใช้งานอยู่** → ปลด `canonical_id = null` และเปลี่ยนกลับเป็น `status = pending` (`unmapped`) เพื่อให้ Admin นำไปจัดกลุ่มใหม่ได้โดยไม่ทำลายคำดิบบนประกาศงานเดิม (พร้อมคำนวณสถิติใหม่)
- **`POST /api/v1/admin/skills/{skill}/swap-canonical`** — สลับให้คำพ้องขึ้นมาเป็น **ชื่อรายการกลางหลัก** แทนตัวเดิม
  - Request Body: `{ "keyword_id": 42 }` (`keyword_id` ต้องเป็นคำพ้องของ `{skill}`)
  - ผลลัพธ์ฝั่ง Server (`DB::transaction`): ยก `#42` ขึ้นเป็นรายการกลาง (`canonical_id = null`, รับช่วง `skill_category_id`, `description` และ `skill_level_descriptions` จากตัวเดิม), เปลี่ยนตัวเดิมและพี่น้องคำพ้องทั้งหมดในกลุ่มให้ชี้ `canonical_id = 42`, และเรียก `defer(RecalculateJobRoleStats)` ให้สถิติแสดงภายใต้ชื่อหลักใหม่ทันที

---

### 4.9 `POST /api/v1/admin/skills/{skill}/reject` — ปฏิเสธคำทักษะขยะและถอดออกจากประกาศงานอัตโนมัติ

- **สิทธิ์การเข้าถึง:** `Role: admin` + `RequireSpaSession`
- **เงื่อนไข:** ใช้กับคำใหม่สถานะ `pending` (`unmapped`) ที่ไม่ใช่ทักษะจริง (เช่น `"ด่วนมาก"`, `"ขยันอดทน"`)
- **ผลลัพธ์ฝั่ง Server (`DB::transaction`):**
  1. ถอดความสัมพันธ์ในตาราง `job_posting_skill` ของ `{skill}` ออกจากประกาศงานทั้งหมดอัตโนมัติ
  2. เปลี่ยนสถานะ `{skill}` เป็น `rejected` (`reviewed_by`, `reviewed_at`) เพื่อไม่ให้แสดงในตัวเลือกและบล็อกการพิมพ์ซ้ำ
  3. คำนวณสถิติใหม่ (`defer(RecalculateJobRoleStats)`) เพื่อให้ประกาศงานที่เหลือทักษะอื่นครบแล้วถูกนำมานับเข้าสถิติได้ทันที (ส่วนประกาศที่ไม่เหลือทักษะเลยจะไม่ถูกนับเข้าสถิติ)

#### Request Body

ไม่มี (ส่ง POST เปล่าได้)

#### Success Response (`200 OK`)

```json
{
  "data": {
    "id": 108,
    "detached_postings_count": 1
  },
  "message": "ปฏิเสธคำทักษะและถอดออกจากประกาศงาน 1 รายการเรียบร้อยแล้ว"
}
```

---

## 5. Job Role Categories & Job Roles (หมวดหมู่สายงาน ข้อมูลกลางตำแหน่งงาน และคำพ้อง)

ใช้โครงสร้างและ Endpoint คู่ขนานเหมือนหมวดที่ 4 ทุกประการ (เปลี่ยน `skill_category_id` เป็น `job_role_category_id`):

| Method & Path | หน้าที่ |
|---|---|
| `GET /api/v1/admin/job-role-categories` | รายการหมวดหมู่สายงานพร้อม `canonical_job_roles_count` |
| `POST /api/v1/admin/job-role-categories` | สร้างหมวดหมู่สายงาน (`name`, optional `sort_order`) |
| `PUT /api/v1/admin/job-role-categories/{jobRoleCategory}` | แก้ไขหมวดหมู่สายงาน |
| `DELETE /api/v1/admin/job-role-categories/{jobRoleCategory}` | ลบหมวดหมู่สายงาน (ตอบ `409` หากยังมี `job_roles` ผูกอยู่รวม `withTrashed()`) |
| `GET /api/v1/admin/job-roles` | รายการตำแหน่งงาน (`group = canonical \| unmapped`, `category_id`, `q` ค้นรวม `keywords`, pagination + `meta.group_counts`) |
| `POST /api/v1/admin/job-roles` | สร้างตำแหน่งงานกลางใหม่ (`name`, `job_role_category_id`, `description`, optional `keywords`) |
| `PUT /api/v1/admin/job-roles/{jobRole}` | แก้ไขตำแหน่งงานกลาง (`name`, `job_role_category_id`, `description`) |
| `DELETE /api/v1/admin/job-roles/{jobRole}` | Soft Delete ตำแหน่งงานกลางและคำพ้องในกลุ่ม + คำนวณสถิติใหม่ |
| `POST /api/v1/admin/job-roles/{jobRole}/map` | จัดกลุ่มคำตำแหน่งงานใหม่ (`mode = promote_canonical \| map_keyword`) |
| `POST /api/v1/admin/job-roles/{jobRole}/keywords` | เพิ่มคำพ้องใหม่ให้ตำแหน่งงานกลาง |
| `DELETE /api/v1/admin/job-roles/{jobRole}/keywords/{keyword}` | ลบคำพ้อง (หรือปลดกลับเป็น `unmapped` หากมีประกาศใช้งานอยู่) |
| `POST /api/v1/admin/job-roles/{jobRole}/swap-canonical` | สลับให้คำพ้องขึ้นมาเป็นชื่อตำแหน่งงานกลางหลักแทน |
| `POST /api/v1/admin/job-roles/{jobRole}/reject` | **ปฏิเสธชื่อตำแหน่งงานขยะและถอดถอนประกาศงานที่ใช้คำนี้ออกจากหน้าเว็บอัตโนมัติ** (ดูรายละเอียดด้านล่าง) |

### ข้อแตกต่างเฉพาะของ `POST /api/v1/admin/job-roles/{jobRole}/reject`

เนื่องจากประกาศงานไม่สามารถอยู่บนหน้าเว็บโดยไม่มีตำแหน่งงานได้ เมื่อ Admin ปฏิเสธชื่อตำแหน่งงานขยะ (`status = pending`):
- **Request Body (`RejectReasonRequest`):** บังคับส่ง `rejection_reason` เพื่อแจ้งเหตุผลให้ผู้ประกอบการทราบ
- **ผลลัพธ์ฝั่ง Server (`DB::transaction`):**
  1. ถอดถอนประกาศงานทั้งหมดที่ใช้ `job_role_id` นี้ (`status = rejected`, `approved_at = null`, `reviewed_by = $admin->id`, `rejection_reason`)
  2. ตั้งสถานะ `jobRole` เป็น `rejected` และล้าง Cache `public_overview`
- **Success Response (`200 OK`):**

```json
{
  "data": {
    "id": 49,
    "unpublished_postings_count": 1
  },
  "message": "ปฏิเสธคำตำแหน่งงานและถอดถอนประกาศงานที่เกี่ยวข้อง 1 รายการเรียบร้อยแล้ว"
}
```
