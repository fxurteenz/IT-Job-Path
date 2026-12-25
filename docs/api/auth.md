# Authentication & Employer Registration

> สถานะสัญญา: `Agreed`

เอกสารนี้กำหนดสัญญากลางสำหรับระบบสมัครสมาชิกผู้ประกอบการ การเข้าสู่ระบบ ออกจากระบบ และการตรวจสอบข้อมูลผู้ใช้ปัจจุบัน โดยใช้ **Laravel Sanctum (SPA Cookie-based Session)** ตามมาตรฐานใน `docs/api/README.md`

---

## ข้อตกลงพฤติกรรมระบบร่วมกัน (BE & FE Flow Agreement)

1. **รูปแบบการยืนยันตัวตน:** ใช้ **Web Session Cookie** (`Auth::guard('web')` + `$middleware->statefulApi()`) ไม่มีการสร้างหรือส่ง Bearer Token ใน JSON Response
   - ทุก `POST` Request ฝั่ง FE เรียกผ่าน `resources/js/api/client.js` ซึ่งจัดการ `GET /sanctum/csrf-cookie` และแนบ Header `X-XSRF-TOKEN` ให้อัตโนมัติ
2. **การสมัครสมาชิกผู้ประกอบการแบบ 2 Step (ยิง API ครั้งเดียว):**
   - หน้าฟอร์มฝั่ง FE แบ่ง UI เป็น **2 ขั้นตอน** (Step 1: ข้อมูลบัญชีและชื่อบริษัท / Step 2: ข้อมูลติดต่อและรายละเอียดบริษัท)
   - เมื่อผู้ใช้กดยืนยันใน Step 2 จึงยิง `POST /api/v1/auth/register/employer` **เพียงครั้งเดียว** เพื่อให้ BE บันทึก `Company` และ `User` ภายใต้ Database Transaction เดียวกัน ไม่เกิดข้อมูลค้างครึ่งทาง
   - หาก API ตอบกลับ `422 VALIDATION_ERROR` ในฟิลด์ของ Step 1 (เช่น `email` ซ้ำในระบบ) ฝั่ง FE ต้องสลับกลับไปยัง Step 1 อัตโนมัติพร้อมแสดงข้อความผิดพลาดใต้ช่องนั้น
3. **ไม่ Auto-login หลังสมัครสมาชิก:**
   - เมื่อสมัครสำเร็จ ระบบจะ **ไม่สร้าง Login Session** (ผู้ใช้ยังเป็น Guest)
   - ฝั่ง FE แสดงข้อความแจ้งผลการลงทะเบียน แล้วพาผู้ใช้ไปยังหน้า `/login` เพื่อเข้าสู่ระบบด้วยตนเอง
4. **สถานะบริษัทแบบใช้งานได้ทันที + Post-Moderation (`approved` / `rejected`):**
   - เมื่อสมัครสมาชิกสำเร็จ บริษัทจะมีสถานะ **`approved` (พร้อมใช้งานทันที)** โดยไม่ต้องรอ Admin อนุมัติล่วงหน้า เพื่อให้เริ่มสร้างและเผยแพร่ประกาศงานได้ทันทีหลังเข้าสู่ระบบ
   - ผู้ประกอบการสามารถ Login เข้าระบบได้ทุกสถานะบริษัท (ไม่บล็อก `403` ตอน Login)
   - หาก Admin ตรวจพบบัญชีสแปม/ข้อมูลเท็จในภายหลังและกดระงับบริษัท สถานะจะเปลี่ยนเป็น `rejected` โดยข้อมูล `company.status` และ `company.rejection_reason` จะถูกส่งกลับใน `data.company` เพื่อให้หน้า `/employer` แสดงแบนเนอร์แจ้งเหตุผลที่ถูกระงับ และบล็อกการสร้าง/เผยแพร่ประกาศงานที่ชั้น Policy

---

## โครงสร้างข้อมูลมาตรฐาน: `AuthUser`

ใช้รูปแบบเดียวกันทั้งใน `POST /api/v1/auth/register/employer`, `POST /api/v1/auth/login` และ `GET /api/v1/auth/me` (ผ่าน `App\Http\Resources\V1\AuthUserResource`):

- กรณีผู้ใช้เป็น **`employer`**: `company` จะเป็น Object ข้อมูลบริษัทเสมอ
- กรณีผู้ใช้เป็น **`admin`** (หรือบทบาทอื่นที่ไม่ได้สังกัดบริษัท): `company` จะเป็น `null`

```json
{
  "id": 12,
  "name": "สมชาย ใจดี",
  "email": "hr@example-tech.co.th",
  "role": {
    "value": "employer",
    "label": "ผู้ประกอบการ"
  },
  "company": {
    "id": 5,
    "name": "บริษัท เอ็กแซมเพิล เทค จำกัด",
    "slug": "example-tech",
    "status": {
      "value": "approved",
      "label": "อนุมัติแล้ว"
    },
    "rejection_reason": null
  }
}
```

---

## 1. `POST /api/v1/auth/register/employer` — ลงทะเบียนผู้ประกอบการใหม่

- **สิทธิ์การเข้าถึง:** `Public` (Guest, จำกัดอัตราการเรียกใช้งาน `throttle:5,1`)
- **ผลลัพธ์ฝั่ง Server:** สร้างแถวใน `companies` (**`status = approved` ทันที**, สร้าง `slug` ไม่ซ้ำอัตโนมัติ) และ `users` (`role = employer`, ผูก `company_id`) ใน Transaction เดียวกัน พร้อมสั่ง `Cache::forget('public_overview')` **โดยไม่เปิด Login Session**

### ฟิลด์ใน Request Body

| ชื่อฟิลด์ | ชนิด | จำเป็น | อยู่ใน UI Step | กฎการตรวจสอบ (Validation) | คำอธิบาย |
|---|---|---|---|---|---|
| `company_name` | `string` | ใช่ | Step 1 | `required`, `string`, `max:255` | ชื่อบริษัท / องค์กร |
| `name` | `string` | ใช่ | Step 1 | `required`, `string`, `max:255` | ชื่อ-นามสกุลผู้ติดต่อ |
| `email` | `string` | ใช่ | Step 1 | `required`, `string`, `email`, `max:255`, `unique:users,email` | อีเมลสำหรับเข้าสู่ระบบและติดต่อ |
| `password` | `string` | ใช่ | Step 1 | `required`, `string`, `min:8`, `confirmed` | รหัสผ่าน (อย่างน้อย 8 ตัวอักษร) |
| `password_confirmation` | `string` | ใช่ | Step 1 | `required`, `string` | ยืนยันรหัสผ่าน (ต้องตรงกับ `password`) |
| `contact_phone` | `string` | ใช่ | Step 2 | `required`, `string`, `max:30` | เบอร์โทรศัพท์ติดต่อบริษัท |
| `website` | `string\|null` | ไม่ | Step 2 | `nullable`, `url:http,https`, `max:255` | เว็บไซต์บริษัท (ต้องขึ้นต้นด้วย `http://` หรือ `https://`) |
| `description` | `string\|null` | ไม่ | Step 2 | `nullable`, `string`, `max:2000` | รายละเอียด / แนะนำบริษัท |

### Request Body ตัวอย่าง

```json
{
  "company_name": "บริษัท เอ็กแซมเพิล เทค จำกัด",
  "name": "สมชาย ใจดี",
  "email": "hr@example-tech.co.th",
  "password": "Password123!",
  "password_confirmation": "Password123!",
  "contact_phone": "02-123-4567",
  "website": "https://example-tech.co.th",
  "description": "บริษัทพัฒนาซอฟต์แวร์และโซลูชันคลาวด์สำหรับองค์กร"
}
```

### Success Response (`201 Created`)

> FE สามารถคัดลอก JSON ก้อนนี้ไปใช้ใน `resources/js/mocks/auth-register-employer.json` ได้โดยตรง

```json
{
  "data": {
    "id": 12,
    "name": "สมชาย ใจดี",
    "email": "hr@example-tech.co.th",
    "role": {
      "value": "employer",
      "label": "ผู้ประกอบการ"
    },
    "company": {
      "id": 5,
      "name": "บริษัท เอ็กแซมเพิล เทค จำกัด",
      "slug": "example-tech",
      "status": {
        "value": "approved",
        "label": "อนุมัติแล้ว"
      },
      "rejection_reason": null
    }
  },
  "message": "ลงทะเบียนผู้ประกอบการเรียบร้อยแล้ว กรุณาเข้าสู่ระบบเพื่อเริ่มลงประกาศรับสมัครงาน"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `419` | `CSRF_MISMATCH` | CSRF Token หมดอายุหรือไม่ถูกต้อง (`client.js` จะขอใหม่และลองซ้ำให้อัตโนมัติ 1 ครั้ง) |
| `422` | `VALIDATION_ERROR` | ข้อมูลไม่ครบ, อีเมลซ้ำในระบบ, รหัสผ่านสั้นกว่า 8 ตัวอักษร, ยืนยันรหัสผ่านไม่ตรงกัน หรือรูปแบบ URL เว็บไซต์ไม่ถูกต้อง |
| `429` | `TOO_MANY_REQUESTS` | ส่งคำขอสมัครสมาชิกถี่เกินกำหนด (เกิน 5 ครั้งต่อนาที) |

#### ตัวอย่าง Error `422 VALIDATION_ERROR`

```json
{
  "message": "ข้อมูลที่กรอกไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง",
  "code": "VALIDATION_ERROR",
  "errors": {
    "email": ["อีเมลนี้ถูกใช้งานในระบบแล้ว"],
    "password": ["การยืนยันรหัสผ่านไม่ตรงกัน"],
    "contact_phone": ["กรุณากรอกเบอร์โทรศัพท์ติดต่อ"]
  }
}
```

---

## 2. `POST /api/v1/auth/login` — เข้าสู่ระบบ

- **สิทธิ์การเข้าถึง:** `Public` (Guest, จำกัดอัตราการเรียกใช้งาน `throttle:10,1`)
- **ผลลัพธ์ฝั่ง Server:** ตรวจสอบข้อมูลผ่าน `Auth::guard('web')->attempt(...)` เมื่อสำเร็จจะสั่ง `$request->session()->regenerate()` และส่ง Session Cookie กลับทาง HTTP Header (อนุญาตให้ผู้ประกอบการเข้าสู่ระบบได้ทุกสถานะบริษัท `pending`, `approved`, `rejected`)

### ฟิลด์ใน Request Body

| ชื่อฟิลด์ | ชนิด | จำเป็น | ค่าเริ่มต้น | กฎการตรวจสอบ (Validation) | คำอธิบาย |
|---|---|---|---|---|---|
| `email` | `string` | ใช่ | — | `required`, `string`, `email` | อีเมลบัญชีผู้ใช้ |
| `password` | `string` | ใช่ | — | `required`, `string` | รหัสผ่าน |
| `remember` | `boolean` | ไม่ | `false` | `sometimes`, `boolean` | จดจำการเข้าสู่ระบบไว้ในเบราว์เซอร์ |

### Request Body ตัวอย่าง

```json
{
  "email": "hr@example-tech.co.th",
  "password": "Password123!",
  "remember": true
}
```

### Success Response (`200 OK`)

> FE สามารถคัดลอก JSON ก้อนนี้ไปใช้ใน `resources/js/mocks/auth-login.json` ได้โดยตรง

```json
{
  "data": {
    "id": 12,
    "name": "สมชาย ใจดี",
    "email": "hr@example-tech.co.th",
    "role": {
      "value": "employer",
      "label": "ผู้ประกอบการ"
    },
    "company": {
      "id": 5,
      "name": "บริษัท เอ็กแซมเพิล เทค จำกัด",
      "slug": "example-tech",
      "status": {
        "value": "approved",
        "label": "อนุมัติแล้ว"
      },
      "rejection_reason": null
    }
  },
  "message": "เข้าสู่ระบบเรียบร้อยแล้ว"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `419` | `CSRF_MISMATCH` | CSRF Token หมดอายุหรือไม่ถูกต้อง |
| `422` | `VALIDATION_ERROR` | ไม่ได้กรอกอีเมล/รหัสผ่าน หรือ **อีเมลหรือรหัสผ่านไม่ถูกต้อง** (ส่งกลับที่ `errors.email`) |
| `429` | `TOO_MANY_REQUESTS` | พยายามเข้าสู่ระบบผิดพลาดหรือยิงคำขอถี่เกินกำหนด (เกิน 10 ครั้งต่อนาที) |

#### ตัวอย่าง Error กรณีอีเมลหรือรหัสผ่านไม่ถูกต้อง (`422 VALIDATION_ERROR`)

```json
{
  "message": "ข้อมูลที่กรอกไม่ถูกต้อง กรุณาตรวจสอบอีกครั้ง",
  "code": "VALIDATION_ERROR",
  "errors": {
    "email": ["อีเมลหรือรหัสผ่านไม่ถูกต้อง"]
  }
}
```

---

## 3. `POST /api/v1/auth/logout` — ออกจากระบบ

- **สิทธิ์การเข้าถึง:** `Authenticated` (`auth:sanctum`)
- **ผลลัพธ์ฝั่ง Server:** เรียก `Auth::guard('web')->logout()`, ทำลาย Session ปัจจุบัน (`invalidate()`) และสร้าง CSRF Token ใหม่ (`regenerateToken()`)

### Request Body

ไม่มี (ส่ง POST เปล่าได้)

### Success Response (`200 OK`)

```json
{
  "data": null,
  "message": "ออกจากระบบเรียบร้อยแล้ว"
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `401` | `UNAUTHENTICATED` | ไม่ได้เข้าสู่ระบบ หรือ Session หมดอายุไปแล้ว |
| `419` | `CSRF_MISMATCH` | CSRF Token หมดอายุหรือไม่ถูกต้อง |

---

## 4. `GET /api/v1/auth/me` — ดึงข้อมูลผู้ใช้ปัจจุบัน

- **สิทธิ์การเข้าถึง:** `Authenticated` (`auth:sanctum`)
- **หมายเหตุ:** มี Route เริ่มต้นอยู่ใน `routes/api.php` แล้ว โดยให้ทีม BE ปรับไปใช้ `AuthUserResource` เดียวกับ Login เพื่อให้ได้ฟิลด์ `company.slug` และ `company.rejection_reason` ตรงกันทั้งหมด

### Success Response (`200 OK`)

#### ตัวอย่างกรณีผู้ประกอบการที่บริษัทถูกปฏิเสธ (`rejected`)

```json
{
  "data": {
    "id": 12,
    "name": "สมชาย ใจดี",
    "email": "hr@example-tech.co.th",
    "role": {
      "value": "employer",
      "label": "ผู้ประกอบการ"
    },
    "company": {
      "id": 5,
      "name": "บริษัท เอ็กแซมเพิล เทค จำกัด",
      "slug": "example-tech",
      "status": {
        "value": "rejected",
        "label": "ไม่อนุมัติ"
      },
      "rejection_reason": "ไม่สามารถยืนยันข้อมูลติดต่อของบริษัทได้ กรุณาตรวจสอบเบอร์โทรศัพท์และเว็บไซต์อีกครั้ง"
    }
  }
}
```

#### ตัวอย่างกรณีผู้ดูแลระบบ (`admin`)

```json
{
  "data": {
    "id": 1,
    "name": "ผู้ดูแลระบบหลัก",
    "email": "admin@university.ac.th",
    "role": {
      "value": "admin",
      "label": "ผู้ดูแลระบบ"
    },
    "company": null
  }
}
```

### Error Cases เฉพาะของ Endpoint นี้

| HTTP | `code` | เงื่อนไขที่เกิด |
|---|---|---|
| `401` | `UNAUTHENTICATED` | ยังไม่ได้เข้าสู่ระบบ หรือ Session หมดอายุ |
