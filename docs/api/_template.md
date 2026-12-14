# [ชื่อหมวดหมู่ เช่น Job Roles / Job Postings]

> สถานะสัญญา: `Draft` | `Agreed` | `Implemented`

---

## 1. `[METHOD] /api/v1/...` — [คำอธิบายสั้นๆ]

- **สิทธิ์การเข้าถึง:** `Public` | `Authenticated` | `Role: employer` | `Role: admin`
- **ผู้รับผิดชอบ:** BE `@...` / FE `@...`

### Query Parameters (ถ้ามี)

| ชื่อ | ชนิด | จำเป็น | ค่าเริ่มต้น | คำอธิบาย |
|---|---|---|---|---|
| `page` | `int` | ไม่ | `1` | หน้าที่ต้องการ |
| `per_page` | `int` | ไม่ | `20` | จำนวนต่อหน้า (สูงสุด 100) |
| `period` | `string` | ไม่ | `all` | ช่วงเวลา: `6m`, `1y`, `all` |

### Request Body (ถ้ามี)

```json
{
  "job_role_id": 1,
  "title": "Backend Developer",
  "skills": [
    { "skill_id": 10, "required_level": 3, "is_required": true }
  ]
}
```

### Success Response (`200 OK` / `201 Created`)

> FE สามารถคัดลอก JSON ก้อนนี้ไปใช้ใน `resources/js/mocks/` ได้โดยตรง

```json
{
  "data": {
    "id": 1
  },
  "message": "บันทึกข้อมูลเรียบร้อยแล้ว"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `403` | `FORBIDDEN` | บริษัทของผู้ประกอบการยังไม่ได้รับการอนุมัติจาก Admin |
| `409` | `CONFLICT` | ประกาศงานอยู่ในสถานะที่ไม่สามารถส่งตรวจสอบซ้ำได้ |
| `422` | `VALIDATION_ERROR` | ข้อมูลไม่ครบถ้วนหรือรหัส Skill ยังไม่ผ่านการอนุมัติ |
