# Job Roles & Skill Demand Summary (ตัวอย่างสัญญาสำหรับ Phase 1)

> สถานะสัญญา: `Agreed` (พร้อมไฟล์ Mock ใน `resources/js/mocks/job-roles.json`)

---

## 1. `GET /api/v1/public/job-roles` — รายชื่อกลุ่มตำแหน่งงานกลางที่เปิดแสดงสถิติ (พร้อมคำพ้อง)

- **สิทธิ์การเข้าถึง:** `Public`
- **ข้อตกลง:**
  - คืนเฉพาะ **รายการกลาง (`status = approved`, `canonical_id IS NULL`, `deleted_at IS NULL`)** เท่านั้น เพื่อให้หน้า `/job-roles` แสดง 1 การ์ดต่อ 1 กลุ่มความหมาย
  - แนบอาร์เรย์ `keywords` (`[{ "id": 31, "name": "Node.js Backend Developer" }, ...]`) ของแต่ละตำแหน่งงานกลาง เพื่อให้ **Job Role Combobox** ในฟอร์มลงประกาศงานผู้ประกอบการค้นเจอและเลือกใช้ทั้งชื่อกลางหรือคำพ้อง (`"Node.js Backend Developer (จัดอยู่ในกลุ่ม Backend Developer)"`) ได้โดยไม่ต้องเข้าคิว Admin ซ้ำ
  - `total_approved_postings` นับรวมประกาศงานที่ผ่านเกณฑ์เข้าสถิติแล้วทั้งที่ใช้รหัสรายการกลางโดยตรงและที่ใช้รหัสคำพ้องในกลุ่มเดียวกัน

### Query Parameters

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `category` | `string` | ไม่ | — | กรองตาม `slug` ของสายงาน (`it-digital`, `business-accounting`, `engineering-manufacturing`) |
| `q` | `string` | ไม่ | — | ค้นหาตามชื่อตำแหน่งงานกลาง (`name`) หรือชื่อคำพ้อง (`keywords.name`) |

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
      "keywords": [
        { "id": 31, "name": "Node.js Backend Developer" }
      ],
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
| `period` | `string` | ไม่ | `all` | ช่วงเวลาที่ใช้วิเคราะห์: `6m` (6 เดือนเต็มล่าสุดก่อนเดือนปัจจุบัน), `1y` (12 เดือนเต็มล่าสุดก่อนเดือนปัจจุบัน), `all` (ทั้งหมด) |

### ข้อตกลงพฤติกรรมระบบร่วมกัน (BE & FE Flow Agreement)

1. **นิยามช่วงเวลา `period` (อิง bucket รายเดือน `YYYY-MM-01`):**
   - `6m`: ไม่รวมเดือนปัจจุบัน (`period >= now()->startOfMonth()->subMonths(6)` และ `period < now()->startOfMonth()`)
   - `1y`: ไม่รวมเดือนปัจจุบัน (`period >= now()->startOfMonth()->subMonths(12)` และ `period < now()->startOfMonth()`)
   - `all`: ไม่กรอง `period` (รวมเดือนปัจจุบันทั้งหมดที่มีในตารางสถิติ)
2. **การกรองและยุบรวมทักษะตามข้อมูลกลาง:** แสดงเฉพาะ **รายการกลาง (`canonical`)** ของทักษะที่มี `status = approved` และ `deleted_at IS NULL` โดยตัวเลขใน `job_role_skill_monthly_stats` ได้รวมประกาศงานที่ใช้คำพ้อง (`keywords`) เข้ามาที่ `canonical_id` เรียบร้อยแล้ว (และหากใน 1 ประกาศงานมีการแนบคำพ้องที่ชี้ไปยังทักษะกลางตัวเดียวกันมากกว่า 1 คำ ตอนคำนวณสถิติจะนับเป็น 1 ประกาศงานโดยใช้ `max(required_level)`)
3. **สูตรคำนวณตัวเลข:**
   - `demand_percent`: `total_postings > 0 ? round((posting_count / total_postings) * 100, 1) : 0.0`
   - `median_level`: ใช้ค่าล่าง (Lower median) — เลือกระดับ `1–5` แรกที่ความถี่สะสม `>= ceil(level_total / 2)` แล้วแปลงเป็น `{ "value": int, "label": string }` ด้วย `SkillLevel::toArray()`
   - `level_distribution`: ส่งเป็น JSON Object ที่มีคีย์ `"1"` ถึง `"5"` ครบเสมอ (Cast `(object)` เพื่อไม่ให้กลายเป็น Array)
4. **การจัดเรียงรายการทักษะ:** เรียงตาม `posting_count DESC` แล้วตามชื่อทักษะ `name ASC`
5. **กรณีตำแหน่งงานไม่มีข้อมูลสถิติในช่วงเวลาที่เลือก:** คืน `200 OK` พร้อม `total_postings: 0` และ `skills: []`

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

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `404` | `NOT_FOUND` | ไม่พบ `slug` ของตำแหน่งงาน, ตำแหน่งงานยังไม่ผ่านการอนุมัติ, หรือถูก Soft Delete |
| `422` | `VALIDATION_ERROR` | ค่า `period` ไม่ใช่ `6m`, `1y`, หรือ `all` |
