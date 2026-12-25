# Public Overview API (ข้อมูลสรุปภาพรวมสำหรับหน้า Landing Page)

> สถานะสัญญา: `Agreed`

เอกสารนี้กำหนดสัญญากลางสำหรับดึงตัวเลขภาพรวมจริงของระบบและตำแหน่งงานยอดนิยม 6 อันดับแรกเพื่อแสดงบนหน้าแรก `/` ตามมาตรฐานใน [`README.md`](./README.md)

---

## ข้อตกลงพฤติกรรมระบบร่วมกัน (BE & FE Flow Agreement)

1. **นิยามตัวเลขสรุปบน Hero Section (`data.counts`):**
   - `published_postings`: จำนวนประกาศงานที่กำลังเปิดรับสมัครอยู่จริงบนหน้าเว็บไซต์ (`JobPosting::published()` คือ `status = approved`, ยังไม่เลย `expires_at`, `deleted_at IS NULL` และบริษัทมีสถานะ `approved` — **รวมประกาศที่มีคำใหม่รอ Admin จัดกลุ่มด้วย** เพราะประกาศเหล่านั้นแสดงบน Job Board จริงแล้ว)
   - `approved_companies`: จำนวนบริษัทผู้ประกอบการที่ใช้งานอยู่ (`status = approved`)
   - `approved_job_roles`: จำนวน **รายการกลาง (`canonical`)** ของตำแหน่งงาน (`status = approved`, `canonical_id IS NULL`, `deleted_at IS NULL` — **ไม่นับคำพ้องซ้ำ**)
   - `approved_skills`: จำนวน **รายการกลาง (`canonical`)** ของทักษะ (`status = approved`, `canonical_id IS NULL`, `deleted_at IS NULL` — **ไม่นับคำพ้องซ้ำ**)
2. **นิยามตำแหน่งงานยอดนิยม 6 อันดับแรก (`data.top_job_roles`):**
   - แสดงเฉพาะ **รายการกลาง (`canonical`)** ของตำแหน่งงานสูงสุด `6` อันดับแรก
   - `total_approved_postings` ใช้นิยามเดียวกับหน้า `/job-roles` (`GET /api/v1/public/job-roles`) คือยอดประกาศสะสมที่ผ่านเกณฑ์นับเข้าสถิติแล้ว (รวมทั้งประกาศที่ใช้ชื่อกลางโดยตรงและประกาศที่ใช้คำพ้องของตำแหน่งงานนั้น) เพื่อให้เมื่อผู้ใช้คลิกการ์ดไปยัง `/job-roles?role=<slug>` ตัวเลขตรงกัน 100%
   - เรียงลำดับตาม `total_approved_postings DESC` แล้วตาม `name ASC`
3. **การทำ Cache และการล้าง Cache อัตโนมัติ (รองรับ Shared Hosting):**
   - ใช้ `Cache::remember('public_overview', 300, ...)` (5 นาที) บน `database` cache store
   - ทุกครั้งที่มีการเผยแพร่/แก้ไข/ปิด/ลบประกาศงาน, สมัครผู้ประกอบการใหม่, หรือ Admin จัดกลุ่มคำ/ระงับบริษัท/ถอดถอนประกาศ/กดคำนวณสถิติใหม่ ฝั่ง BE ต้องสั่ง `Cache::forget('public_overview')` ทันทีเพื่อให้หน้าแรกแสดงผลล่าสุดโดยไม่ต้องรอครบ 5 นาที

---

## 1. `GET /api/v1/public/overview` — ตัวเลขสรุปหน้าแรกและ Top 6 ตำแหน่งงานยอดนิยม

- **สิทธิ์การเข้าถึง:** `Public`
- **ผู้รับผิดชอบ:** BE-2 / FE-2

### Query Parameters

ไม่มี

### Success Response (`200 OK`)

> FE สามารถคัดลอก JSON ก้อนนี้ไปใช้ใน `resources/js/mocks/public-overview.json` ได้โดยตรง

```json
{
  "data": {
    "counts": {
      "published_postings": 48,
      "approved_companies": 12,
      "approved_job_roles": 14,
      "approved_skills": 32
    },
    "top_job_roles": [
      {
        "id": 1,
        "name": "Backend Developer",
        "slug": "backend-developer",
        "description": "พัฒนาและออกแบบระบบหลังบ้าน ฐานข้อมูล และ API",
        "category": {
          "id": 1,
          "name": "เทคโนโลยีสารสนเทศและดิจิทัล",
          "slug": "it-digital"
        },
        "total_approved_postings": 24
      },
      {
        "id": 2,
        "name": "Frontend Developer",
        "slug": "frontend-developer",
        "description": "พัฒนาส่วนติดต่อผู้ใช้บนเว็บแอปพลิเคชันสมัยใหม่",
        "category": {
          "id": 1,
          "name": "เทคโนโลยีสารสนเทศและดิจิทัล",
          "slug": "it-digital"
        },
        "total_approved_postings": 19
      },
      {
        "id": 5,
        "name": "Data Analyst",
        "slug": "data-analyst",
        "description": "วิเคราะห์ข้อมูลธุรกิจและสร้างรายงานประกอบการตัดสินใจ",
        "category": {
          "id": 1,
          "name": "เทคโนโลยีสารสนเทศและดิจิทัล",
          "slug": "it-digital"
        },
        "total_approved_postings": 16
      },
      {
        "id": 8,
        "name": "นักบัญชีการเงิน (Financial Accountant)",
        "slug": "financial-accountant",
        "description": "จัดทำบัญชี ปิดงบการเงิน และตรวจสอบความถูกต้องตามมาตรฐานบัญชี",
        "category": {
          "id": 2,
          "name": "บริหารธุรกิจและการบัญชี",
          "slug": "business-accounting"
        },
        "total_approved_postings": 14
      },
      {
        "id": 10,
        "name": "Digital Marketing Specialist",
        "slug": "digital-marketing-specialist",
        "description": "วางแผนแคมเปญการตลาดดิจิทัลและวิเคราะห์ผลลัพธ์สื่อออนไลน์",
        "category": {
          "id": 2,
          "name": "บริหารธุรกิจและการบัญชี",
          "slug": "business-accounting"
        },
        "total_approved_postings": 11
      },
      {
        "id": 12,
        "name": "วิศวกรควบคุมคุณภาพ (QA / QC Engineer)",
        "slug": "qa-qc-engineer",
        "description": "ควบคุมมาตรฐานกระบวนการผลิตและตรวจสอบคุณภาพผลิตภัณฑ์",
        "category": {
          "id": 3,
          "name": "วิศวกรรมและอุตสาหกรรมการผลิต",
          "slug": "engineering-manufacturing"
        },
        "total_approved_postings": 9
      }
    ]
  }
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `500` | `SERVER_ERROR` | ข้อผิดพลาดภายในระบบ |
