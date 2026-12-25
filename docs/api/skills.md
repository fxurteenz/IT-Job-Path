# Skills Master Data (รายการทักษะและคำอธิบายระดับความเชี่ยวชาญ 1–5)

> สถานะสัญญา: `Agreed`

เอกสารนี้กำหนดสัญญากลางสำหรับดึงรายการทักษะกลางของระบบ (`skills`) ที่ผ่านการอนุมัติแล้ว พร้อมหมวดหมู่และคำอธิบายระดับความเชี่ยวชาญ 1–5 เพื่อใช้ใน **Skill Picker** ของฟอร์มสร้าง/แก้ไขประกาศงานผู้ประกอบการ และหน้าสาธารณะ

---

## ข้อตกลงพฤติกรรมระบบร่วมกัน (BE & FE Flow Agreement)

1. **แสดงเฉพาะรายการกลางที่พร้อมใช้งาน พร้อมแนบคำพ้อง (`keywords`):**
   - คืนเฉพาะแถวใน `skills` ที่เป็น **รายการกลาง (`status = approved` และ `canonical_id IS NULL`)** และยังไม่ถูก Soft Delete (`deleted_at IS NULL`)
   - แต่ละรายการกลางจะแนบอาร์เรย์ `keywords` (`[{ "id": 42, "name": "JS" }, ...]`) ซึ่งเป็นคำพ้องที่ Admin จัดกลุ่มไว้แล้ว (`status = approved`, `canonical_id = skill.id`, `deleted_at IS NULL`)
   - ใน **Skill Combobox** ของฟอร์มลงประกาศงานผู้ประกอบการ เมื่อพิมพ์ค้นหา (เช่น `"JS"`) ฝั่ง FE จะแนะนำทั้งชื่อรายการกลาง `"JavaScript"` (`skill_id: 5`) และคำพ้อง `"JS (จัดอยู่ในกลุ่ม JavaScript)"` (`skill_id: 42`) ไม่ว่าผู้ประกอบการจะคลิกตัวใด ระบบจะนับสถิติเข้ากลุ่ม `"JavaScript"` ทันทีโดยไม่เกิดคิวรบกวน Admin ซ้ำ (ส่วนคำใหม่ที่ค้นไม่เจอทั้งในชื่อกลางและ `keywords` ผู้ประกอบการสามารถกดยืนยันส่งเป็น `skill_name` ได้ทันที ดูรายละเอียดใน [`employer-job-postings.md`](./employer-job-postings.md))
2. **การเรียงลำดับ:** เรียงตาม `skill_categories.sort_order ASC` แล้วตาม `skills.name ASC` (ส่วน `keywords` ข้างในเรียงตาม `name ASC`) เพื่อให้ฝั่ง FE จัดกลุ่มตามหมวดหมู่ใน Skill Picker ได้สม่ำเสมอ
3. **คำอธิบายระดับ 1–5 ครบทุกทักษะ:** ฟิลด์ `level_descriptions` ต้องส่งเป็น Object ที่มี Key ครบทั้ง `"1"` ถึง `"5"` เสมอ หากทักษะใดไม่มีคำอธิบายเฉพาะในตาราง `skill_level_descriptions` ให้ฝั่ง BE fallback ไปใช้ข้อความมาตรฐานจาก `App\Enums\SkillLevel::from($level)->label()`
4. **การส่งกลับแบบไม่แบ่งหน้า:** เนื่องจากจำนวนทักษะกลางอยู่ในระดับหลักสิบถึงไม่กี่ร้อยรายการ ให้คืนเป็น `ApiResponse::collection(...)` (`{ "data": [...] }`) เพื่อให้ Skill Picker โหลดครั้งเดียวแล้วค้นหา/กรองฝั่ง Client ได้ลื่นไหล หรือส่ง `?category=` / `?q=` เพื่อกรองจาก Server ก็ได้

---

## 1. `GET /api/v1/public/skills` — รายการทักษะที่อนุมัติแล้วพร้อมคำอธิบายระดับ 1–5

- **สิทธิ์การเข้าถึง:** `Public`
- **ผู้รับผิดชอบ:** BE-1 / FE-1

### Query Parameters

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `category` | `string` | ไม่ | — | กรองตาม `slug` ของหมวดหมู่ทักษะ เช่น `software-development`, `data-analytics`, `accounting-finance`, `business-marketing`, `engineering-operations`, `soft-skills` |
| `q` | `string` | ไม่ | — | ค้นหาตามชื่อทักษะกลาง (`name`), คำอธิบาย (`description`), หรือชื่อคำพ้อง (`keywords.name`) แบบ partial match |

### Success Response (`200 OK`)

> FE สามารถคัดลอก JSON ก้อนนี้ไปใช้ใน `resources/js/mocks/skills.json` ได้โดยตรง

```json
{
  "data": [
    {
      "id": 1,
      "name": "การออกแบบและพัฒนา RESTful API",
      "slug": "rest-api-design",
      "description": "การออกแบบ Endpoint, HTTP Status, การยืนยันตัวตน และโครงสร้าง JSON",
      "category": {
        "id": 1,
        "name": "การพัฒนาซอฟต์แวร์และระบบ",
        "slug": "software-development",
        "sort_order": 1
      },
      "keywords": [
        { "id": 41, "name": "REST API" }
      ],
      "level_descriptions": {
        "1": "เข้าใจแนวคิด HTTP Methods, Status Codes และรูปแบบข้อมูล JSON พื้นฐาน",
        "2": "สร้าง CRUD Endpoint พื้นฐานตามโครงสร้างที่กำหนดได้",
        "3": "ออกแบบ REST API ที่มี Validation, Authentication, Pagination และจัดการ Error ได้ครบถ้วน",
        "4": "ออกแบบ API ขนาดใหญ่ รองรับ Versioning, Rate Limiting, Security และปรับจูนประสิทธิภาพได้",
        "5": "กำหนดมาตรฐานสถาปัตยกรรม API ระดับองค์กร และวางระบบเชื่อมต่อข้ามบริการซับซ้อนได้"
      }
    },
    {
      "id": 2,
      "name": "SQL และฐานข้อมูลเชิงสัมพันธ์",
      "slug": "sql-relational-database",
      "description": "การออกแบบ Schema, การเขียนคำสั่ง SQL และการเพิ่มประสิทธิภาพการสืบค้นข้อมูล",
      "category": {
        "id": 1,
        "name": "การพัฒนาซอฟต์แวร์และระบบ",
        "slug": "software-development",
        "sort_order": 1
      },
      "keywords": [
        { "id": 42, "name": "SQL" }
      ],
      "level_descriptions": {
        "1": "เข้าใจตาราง Primary/Foreign Key และเขียนคำสั่ง SELECT เบื้องต้นได้",
        "2": "เขียน JOIN, GROUP BY และสร้างตารางตามหลัก Normalization พื้นฐานได้",
        "3": "ออกแบบ Schema สำหรับระบบงานจริง ใช้ Transaction และวาง Index ได้อย่างเหมาะสม",
        "4": "วิเคราะห์ Execution Plan แก้ปัญหา Slow Query และออกแบบรายงานสถิติซับซ้อนได้",
        "5": "วางสถาปัตยกรรมฐานข้อมูลความพร้อมใช้งานสูง การสำรองกู้คืน และการจัดการข้อมูลขนาดใหญ่ได้"
      }
    },
    {
      "id": 13,
      "name": "การจัดทำงบการเงินตามมาตรฐานบัญชี",
      "slug": "financial-reporting",
      "description": "การบันทึกบัญชี ปรับปรุงรายการ และจัดทำงบการเงินตามมาตรฐาน TFRS",
      "category": {
        "id": 3,
        "name": "การบัญชีและการเงิน",
        "slug": "accounting-finance",
        "sort_order": 3
      },
      "keywords": [],
      "level_descriptions": {
        "1": "เข้าใจสมการบัญชี หมวดบัญชี และโครงสร้างงบการเงินพื้นฐาน",
        "2": "บันทึกรายการค้าประจำวันและกระทบยอดบัญชีเบื้องต้นได้",
        "3": "ปรับปรุงรายการปิดบัญชีและจัดทำงบฐานะการเงิน/งบกำไรขาดทุนได้ด้วยตนเอง",
        "4": "วิเคราะห์ความถูกต้องตามมาตรฐาน TFRS และจัดการรายการซับซ้อนหรือภาษีอากรที่เกี่ยวข้องได้",
        "5": "วางระบบบัญชีและควบคุมภายในระดับองค์กร รวมถึงให้คำปรึกษาเชิงกลยุทธ์ด้านรายงานทางการเงินได้"
      }
    }
  ]
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `500` | `SERVER_ERROR` | ข้อผิดพลาดภายในระบบ |
