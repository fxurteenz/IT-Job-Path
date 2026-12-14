# ข้อตกลงการเขียนโค้ด (Coding Conventions)

เอกสารนี้กำหนดมาตรฐานร่วมกันของทีม **Backend (BE)** และ **Frontend (FE)** เพื่อให้โค้ดอ่านง่ายเป็นมาตรฐานเดียวกันและลดข้อผิดพลาดระหว่างทีม

---

## 1. กฎเหล็กทั่วไป

1. **ภาษาในระบบ:** ข้อความที่แสดงต่อผู้ใช้ (UI, Validation Message, Label ของ Enum) ใช้ **ภาษาไทย** โดยตรง (ไม่ใช้ไฟล์ `lang/` ตามข้อตกลงของโปรเจกต์) ส่วนชื่อตัวแปร คลาส ฟังก์ชัน ตาราง คอลัมน์ และคอมเมนต์ทางเทคนิคเป็น **ภาษาอังกฤษ**
2. **เคารพขอบเขตไฟล์ (Ownership):**
   - ทีม BE แก้ไขเฉพาะ `app/`, `database/`, `routes/api.php`, `config/`, `tests/`
   - ทีม FE แก้ไขเฉพาะ `resources/views/`, `resources/js/`, `resources/css/`, `routes/web.php`
3. **ตรวจ Format ก่อน Commit เสมอ:**
   - BE: `docker compose exec app composer lint` (Laravel Pint)
   - FE: `docker compose run --rm node npm run format` (Prettier)

---

## 2. ข้อตกลงฝั่ง Backend (Laravel 13)

### 2.1 การแบ่งชั้นและการตั้งชื่อ

| ส่วนประกอบ | ตำแหน่ง | รูปแบบการตั้งชื่อ | หน้าที่ |
|---|---|---|---|
| **Action** | `app/Actions/<Domain>/` | `<Verb><Noun>` เช่น `ApproveJobPosting`, `RequestNewSkill` | เก็บ Business Logic 1 คลาสต่อ 1 Use Case มีเมธอดหลักชื่อ `execute(...)` หรือ `__invoke(...)` |
| **Controller** | `app/Http/Controllers/Api/V1/<Area>/` | `<Resource>Controller` | รับ Request → Authorize → เรียก Action → คืน `ApiResponse` (ห้ามเขียน Query หรือ Business Logic ยาวใน Controller) |
| **FormRequest** | `app/Http/Requests/Api/V1/<Area>/` | `<Store|Update|...><Resource>Request` | กำหนด `rules()` และ `messages()` ภาษาไทยครบทุกกฎ |
| **API Resource** | `app/Http/Resources/V1/` | `<Resource>Resource` | แปลง Model เป็นโครงสร้าง JSON ตาม `docs/api/` |
| **Policy** | `app/Policies/` | `<Model>Policy` | ตรวจสอบสิทธิ์ระดับ Model ทุกครั้งที่มีการอ่านข้อมูลภายในหรือแก้ไขข้อมูล |
| **Enum** | `app/Enums/` | `<SingularName>` (Backed string/int enum) | ใช้แทน Magic String/Number ทุกแห่ง และต้องมีเมธอด `label(): string` และ `toArray(): array` (`['value' => ..., 'label' => ...]`) |

### 2.2 การตอบกลับ API (`ApiResponse`)

- ใช้ `App\Support\ApiResponse` เสมอ ห้าม `return response()->json(['status' => true, ...])` รูปแบบเฉพาะตัว
- การส่งรายการข้อมูลต้องผ่าน `JsonResource` เสมอ ห้ามส่ง `$model->toArray()` ออกไปยัง API โดยตรง
- เมื่อคืน Enum ใน Resource ให้ใช้ `$this->status->toArray()` เพื่อส่ง `{ "value": "...", "label": "..." }`

### 2.3 Database & Migrations

- ชื่อตารางเป็นพหูพจน์ `snake_case` (`job_postings`), ตาราง Pivot เป็นเอกพจน์เรียงตามลำดับหรือความสัมพันธ์หลัก (`job_posting_skill`)
- Foreign key ใช้ `foreignId('job_role_id')->constrained()->...` พร้อมระบุพฤติกรรม `cascadeOnDelete()` หรือ `nullOnDelete()` ให้ชัดเจนทุกครั้ง
- **ห้ามแก้ไขไฟล์ Migration ที่ถูก Merge เข้า `develop` หรือ `main` แล้ว** หากต้องการปรับโครงสร้าง ให้สร้างไฟล์ Migration ใหม่เสมอ (สำคัญมากต่อการสร้าง SQL delta ไปรันบน Shared Hosting)
- ระวังปัญหา N+1 Query: ใช้ `with([...])` Eager Loading ก่อนส่งเข้า Resource เสมอ

---

## 3. ข้อตกลงฝั่ง Frontend (Blade Shell + Alpine.js + Tailwind v4)

### 3.1 บทบาทของ Blade และ `routes/web.php`

- `routes/web.php` มีเฉพาะ `Route::view('/path', 'pages....')` และ Middleware (`guest`, `auth`, `role:employer`, `role:admin`) เท่านั้น
- ไฟล์ใน `resources/views/pages/**` เป็นโครงหน้า (Page Shell) ที่ประกอบ Layout และ `<x-ui.*>` Components เข้ากับ Alpine component (`x-data="componentName()"`)
- Reusable UI Primitives เก็บไว้ใน `resources/views/components/ui/` (เรียกใช้ด้วย `<x-ui.button>`, `<x-ui.input>`, `<x-ui.badge>`, `<x-ui.modal>`, `<x-ui.card>`)

### 3.2 การเขียน Alpine.js และ JavaScript

- **ห้ามเขียน JavaScript Logic ยาวใน attribute `x-data="{ ... }"` บนไฟล์ Blade** (อนุญาตเฉพาะ state UI เล็กๆ 1–2 ตัวแปร เช่น `x-data="{ mobileMenuOpen: false }"`)
- Logic ของหน้าจอให้แยกเป็นไฟล์ ES Module ใน `resources/js/components/<name>.js` แล้วลงทะเบียนผ่าน `Alpine.data('<name>', ...)` ใน `resources/js/app.js`
- Global state ที่ใช้ข้ามคอมโพเนนต์ (เช่น ข้อมูลผู้ใช้ปัจจุบัน `auth`, การแจ้งเตือน `toast`) เก็บไว้ใน `resources/js/stores/`
- **ห้ามเรียก `fetch()` ตรงๆ ใน Component** ทุกการเรียก API ต้องผ่านฟังก์ชันใน `resources/js/api/endpoints/*.js` ซึ่งเรียกใช้ `resources/js/api/client.js` อีกทอดหนึ่ง เพื่อให้การจัดการ CSRF, Cookie, Mock Data และ Error `401/403/422/500` อยู่ที่จุดเดียว
- **ทุกหน้าที่ดึงข้อมูลจาก API ต้องรองรับครบ 4 สถานะ:**
  1. `loading` (แสดง Skeleton หรือตัวบ่งชี้การโหลด)
  2. `empty` (ข้อความเมื่อยังไม่มีข้อมูล พร้อมปุ่มแนะนำขั้นตอนถัดไปถ้ามี)
  3. `error` (แสดงข้อความผิดพลาดจาก `error.message` พร้อมปุ่มลองใหม่)
  4. `ready` (แสดงข้อมูลจริง และใช้ `x-text` แทน `x-html` เสมอเพื่อป้องกัน XSS)

### 3.3 Tailwind CSS v4, Design Tokens และ Accessibility

- ใช้ CSS-first Configuration ของ Tailwind v4 ใน `resources/css/app.css` ผ่าน `@theme`
- **ห้าม Hardcode ค่าสี Hex ดิบในหน้าจอ** ให้ใช้ Semantic Tokens ที่กำหนดไว้ เช่น `bg-surface`, `text-foreground`, `text-muted`, `bg-primary`, `text-primary-foreground`, `border-border`, `bg-danger`
- ใช้ Element มาตรฐานตามหลัก Modern Web & Accessibility:
  - Modal ใช้ `<dialog>` มาตรฐานผ่าน `<x-ui.modal>` (เปิดด้วย `.showModal()`, มี `closedby="any"` และ `aria-labelledby`) ห้ามล็อกหน้าด้วยการใส่ `overflow: hidden` บน `<body>`
  - ฟอร์มทุกช่องต้องมี `<label for="...">` คู่กับ `id`, แสดงข้อผิดพลาดจาก `422 errors.<field>` คู่กับ `aria-invalid` และ `aria-describedby`, และกำหนด `type="button"` ให้ปุ่มที่ไม่ใช่ปุ่ม Submit เสมอ
