# มาตรฐาน API Response และ Error Format (`/api/v1`)

เอกสารนี้เป็น **สัญญากลาง (API Contract)** ระหว่างทีม **Backend (BE)** และ **Frontend (FE)** ทุก Endpoint ภายใต้ `/api/v1/*` ต้องส่ง Response ตามรูปแบบในเอกสารนี้เท่านั้น

---

## 1. Base URL และการยืนยันตัวตน (Authentication)

- **Base URL:** `/api/v1`
- **Headers มาตรฐานที่ FE ต้องส่งทุกครั้ง:**
  - `Accept: application/json`
  - `Content-Type: application/json` (กรณีมี body ที่ไม่ใช่ `FormData`)
  - `X-Requested-With: XMLHttpRequest`
- **Authentication:** ใช้ **Laravel Sanctum (SPA Cookie-based Session)**
  1. ก่อนยิง request ประเภท `POST`, `PUT`, `PATCH`, `DELETE` ครั้งแรก ให้เรียก `GET /sanctum/csrf-cookie` (`resources/js/api/client.js` จัดการให้อัตโนมัติ)
  2. อ่านค่า cookie `XSRF-TOKEN` แล้วแนบใน header `X-XSRF-TOKEN`
  3. ส่ง `credentials: 'same-origin'` เสมอ

---

## 2. รูปแบบข้อมูลทั่วไป (Data Conventions)

| หัวข้อ | ข้อตกลง | ตัวอย่าง |
|---|---|---|
| ชื่อ Key | `snake_case` ทั้ง Request และ Response | `job_role_id`, `required_level` |
| วันและเวลา | ISO-8601 พร้อม Timezone (`Asia/Bangkok`) หรือ `null` | `"2026-12-14T18:00:00+07:00"` |
| วันที่ (Date only) | `YYYY-MM-DD` | `"2026-12-01"` |
| Enum | ส่งเป็น Object ที่มีทั้ง `value` และ `label` ภาษาไทย | `{ "value": "approved", "label": "อนุมัติแล้ว" }` |
| Boolean | `true` / `false` (ห้ามส่ง `0` / `1`) | `"is_required": true` |
| ตัวเลขเงิน/เปอร์เซ็นต์ | `number` (integer หรือ float ตามความเหมาะสม) | `"demand_percent": 78.5` |

---

## 3. รูปแบบ Response กรณีสำเร็จ (`2xx`)

### 3.1 ข้อมูลรายการเดียว (`200 OK`)
```json
{
  "data": {
    "id": 1,
    "name": "Backend Developer",
    "slug": "backend-developer",
    "status": {
      "value": "approved",
      "label": "อนุมัติแล้ว"
    }
  }
}
```

### 3.2 รายการไม่แบ่งหน้า เช่น Dropdown / Master list (`200 OK`)
```json
{
  "data": [
    { "id": 1, "name": "เทคโนโลยีสารสนเทศ", "slug": "it" },
    { "id": 2, "name": "บริหารธุรกิจและการบัญชี", "slug": "business-accounting" }
  ]
}
```

### 3.3 รายการแบบแบ่งหน้า (`200 OK`)
```json
{
  "data": [
    {
      "id": 101,
      "title": "Junior Backend Developer (Laravel)"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 134,
    "last_page": 7
  },
  "links": {
    "first": "http://localhost:8000/api/v1/public/job-postings?page=1",
    "last": "http://localhost:8000/api/v1/public/job-postings?page=7",
    "prev": null,
    "next": "http://localhost:8000/api/v1/public/job-postings?page=2"
  }
}
```

### 3.4 สร้าง/แก้ไข/ดำเนินการสำเร็จพร้อมข้อความแจ้งผู้ใช้ (`200 OK` / `201 Created`)
```json
{
  "data": {
    "id": 101,
    "status": {
      "value": "pending",
      "label": "รอตรวจสอบ"
    }
  },
  "message": "ส่งประกาศงานเพื่อรอการอนุมัติเรียบร้อยแล้ว"
}
```

---

## 4. รูปแบบ Response กรณีผิดพลาด (`4xx` / `5xx`)

ทุก Error จาก `/api/*` จะถูกแปลงเป็น JSON รูปแบบเดียวกันเสมอ:

```json
{
  "message": "ข้อมูลที่กรอกไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง",
  "code": "VALIDATION_ERROR",
  "errors": {
    "title": ["กรุณากรอกชื่อตำแหน่งงาน"],
    "skills.0.required_level": ["ระดับทักษะต้องอยู่ระหว่าง 1 ถึง 5"]
  }
}
```

> หมายเหตุ: ฟิลด์ `errors` จะมีเฉพาะกรณี `422 VALIDATION_ERROR` เท่านั้น

### ตารางรหัส Error มาตรฐาน (`code`)

| HTTP Status | `code` | ความหมาย | การจัดการฝั่ง FE |
|---|---|---|---|
| `400` | `BAD_REQUEST` | คำขอไม่ถูกต้องตามเงื่อนไข | แสดง `message` |
| `401` | `UNAUTHENTICATED` | ยังไม่ได้เข้าสู่ระบบ หรือ Session หมดอายุ | พาไปหน้า `/login` |
| `403` | `FORBIDDEN` | ไม่มีสิทธิ์เข้าถึง หรือบัญชียังไม่ผ่านการอนุมัติ | แสดง `message` แจ้งสิทธิ์ |
| `404` | `NOT_FOUND` | ไม่พบข้อมูลหรือ Endpoint ที่เรียก | แสดงสถานะไม่พบข้อมูล |
| `409` | `CONFLICT` | ข้อมูลซ้ำ หรือสถานะปัจจุบันไม่อนุญาตให้ทำรายการนี้ | แสดง `message` |
| `419` | `CSRF_MISMATCH` | CSRF token หมดอายุ | `client.js` ขอ cookie ใหม่และลองซ้ำ 1 ครั้ง |
| `422` | `VALIDATION_ERROR` | ข้อมูลไม่ผ่านการตรวจสอบ (FormRequest) | ผูกข้อความจาก `errors.<field>` เข้ากับช่องฟอร์ม |
| `429` | `TOO_MANY_REQUESTS` | เรียกถี่เกินกำหนด | แจ้งให้รอสักครู่แล้วลองใหม่ |
| `500` | `SERVER_ERROR` | ข้อผิดพลาดภายในระบบ | แสดงข้อความแจ้งเตือนทั่วไป |

---

## 5. ขั้นตอนตกลง API Contract และทำ Mock Data ระหว่างทีม

1. ก่อนเริ่มสปรินต์/ฟีเจอร์ ทีม BE และ FE ตกลงรายละเอียด Endpoint ร่วมกัน แล้วเขียนลงไฟล์ `docs/api/<feature>.md` โดยคัดลอกจาก [`_template.md`](./_template.md)
2. ทีม FE คัดลอก JSON ตัวอย่างในหัวข้อ **Success Response** ไปวางใน `resources/js/mocks/<feature>.json`
3. ระหว่างที่ BE ยังพัฒนาไม่เสร็จ FE สามารถตั้ง `VITE_USE_MOCKS=true` ใน `.env` (หรือระบุ mock handler ใน `resources/js/api/endpoints/*.js`) เพื่อพัฒนา UI ขนานกันได้ทันที
4. เมื่อ BE ทำเสร็จและเปิด PR ต้องมี Feature Test ยืนยันว่าโครงสร้าง JSON ตรงกับที่ระบุใน `docs/api/<feature>.md`
