# Job Roles & Skill Demand Summary (ตัวอย่างสัญญาสำหรับ Phase 1)

> สถานะสัญญา: `Agreed` (พร้อมไฟล์ Mock ใน `resources/js/mocks/job-roles.json`)

---

## 1. `GET /api/v1/public/job-roles` — รายชื่อกลุ่มตำแหน่งงานที่เปิดแสดงสถิติ

- **สิทธิ์การเข้าถึง:** `Public`

### Query Parameters

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `category` | `string` | ไม่ | — | กรองตาม `slug` ของสายงาน (`it-digital`, `business-accounting`, `engineering-manufacturing`) |
| `q` | `string` | ไม่ | — | ค้นหาตามชื่อตำแหน่งงาน |

### Success Response (`200 OK`)

```json
{
  "data": [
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
    }
  ]
}
```

---

## 2. `GET /api/v1/public/job-roles/{slug}/skills` — สรุปทักษะที่ตลาดต้องการของตำแหน่งงาน

- **สิทธิ์การเข้าถึง:** `Public`

### Query Parameters

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `period` | `string` | ไม่ | `all` | ช่วงเวลาที่ใช้วิเคราะห์: `6m` (6 เดือนล่าสุด), `1y` (1 ปีล่าสุด), `all` (ทั้งหมด) |

### Success Response (`200 OK`)

```json
{
  "data": {
    "job_role": {
      "id": 1,
      "name": "Backend Developer",
      "slug": "backend-developer"
    },
    "period": "6m",
    "total_postings": 20,
    "skills": [
      {
        "skill_id": 1,
        "name": "SQL & Relational Database",
        "slug": "sql-relational-database",
        "category_name": "ฐานข้อมูลและข้อมูล",
        "posting_count": 17,
        "demand_percent": 85.0,
        "median_level": {
          "value": 3,
          "label": "ระดับ 3: ปฏิบัติงานได้ด้วยตนเอง"
        },
        "level_distribution": {
          "1": 0,
          "2": 4,
          "3": 9,
          "4": 3,
          "5": 1
        }
      }
    ]
  }
}
```
