# Frontend Contract: ระบบจัดการประกาศรับสมัครงานของผู้ประกอบการ

> สถานะสัญญา: `Agreed`  
> อ้างอิง API Contract: [`docs/api/employer-job-postings.md`](../api/employer-job-postings.md), [`docs/api/skills.md`](../api/skills.md), [`docs/api/job-roles.md`](../api/job-roles.md)

เอกสารนี้เป็น **ข้อตกลงกลางฝั่ง Frontend (FE-A และ FE-B)** เพื่อให้การแยกพัฒนา `Foundation (Ticket 4)`, `หน้ารายการ + Dashboard (Ticket 5)` และ `หน้าฟอร์มสร้าง/แก้ไข + Skill Picker (Ticket 6)` เชื่อมต่อกันได้ทันทีโดยไม่เกิดชื่อฟังก์ชัน Props หรือพฤติกรรม UX ขัดแย้งกัน

---

## 1. Web Routes, Query Parameters และ Sidebar Navigation

### 1.1 Web Routes (`routes/web.php`)
อยู่ภายใต้กลุ่ม `employer.` (`middleware(['auth', 'role:employer'])`) และใช้เฉพาะ `Route::view()` เท่านั้น:

| URL | View | Route Name | Query Parameters ที่รองรับ |
|---|---|---|---|
| `/employer` | `pages.employer.dashboard` | `employer.dashboard` | — |
| `/employer/job-postings` | `pages.employer.job-postings.index` | `employer.job-postings.index` | `status`, `q`, `page` |
| `/employer/job-postings/create` | `pages.employer.job-postings.create` | `employer.job-postings.create` | `from` *(ID ประกาศเดิมสำหรับโหมดคัดลอก)* |
| `/employer/job-postings/{id}/edit` | `pages.employer.job-postings.edit` | `employer.job-postings.edit` | — |

> **การส่ง `{id}` ในหน้า `edit.blade.php`:** ห้ามดึงข้อมูลจาก DB ใน Blade — ให้ส่งเฉพาะ ID จาก URL ผ่าน `data-posting-id="{{ request()->route('id') }}"` หรือส่งเข้า Alpine Expression `x-data="employerJobPostingForm({ mode: 'edit', postingId: @js((int) request()->route('id')) })"` เท่านั้น

### 1.2 Sidebar (`resources/views/components/dashboard/sidebar-nav.blade.php`)
- **ภาพรวม:** `route => 'employer.dashboard'`, `active => 'employer.dashboard*'`
- **ประกาศงานของฉัน:** `route => 'employer.job-postings.index'`, `active => ['employer.job-postings.index', 'employer.job-postings.edit']` *(ห้ามใช้ wildcard `employer.job-postings.*` เพราะจะไป highlight ซ้อนกับหน้า `create`)*
- **สร้างประกาศงาน:** `route => 'employer.job-postings.create'`, `active => 'employer.job-postings.create'`
  - กรณี `$store.auth.user?.company?.status?.value === 'rejected'` ให้ซ่อนหรือ disable ปุ่ม/ลิงก์เข้าหน้าสร้างประกาศงาน (และในหน้า `create` เองก็มี guard บล็อกฟอร์มซ้ำอีกชั้น)

---

## 2. สัญญา API Client Layer และ Mock Data (`FE-A` สร้างใน Ticket 4)

ทุก Component **ห้ามเรียก `fetch()` โดยตรง** ต้องเรียกผ่านฟังก์ชันต่อไปนี้เท่านั้น:

### 2.1 `resources/js/api/endpoints/employerJobPostings.js`

```js
// คืน { data: EmployerJobPostingSummary[], meta: { current_page, per_page, total, last_page, status_counts }, links }
export function listEmployerJobPostings(params = {}) // params: { status?, q?, page?, per_page? }

// คืน { data: EmployerJobPostingDetail }
export function getEmployerJobPosting(id)

// คืน { data: EmployerJobPostingDetail, message: string } (201)
export function createEmployerJobPosting(payload)

// คืน { data: EmployerJobPostingDetail, message: string } (200)
export function updateEmployerJobPosting(id, payload)

// คืน { data: EmployerJobPostingDetail, message: string } (200)
export function submitEmployerJobPosting(id)

// คืน { data: EmployerJobPostingDetail, message: string } (200)
export function withdrawEmployerJobPosting(id)

// คืน { data: EmployerJobPostingDetail, message: string } (200)
export function closeEmployerJobPosting(id)

// คืน { data: null, message: string } (200)
export function deleteEmployerJobPosting(id)
```

### 2.2 `resources/js/api/endpoints/skills.js`

```js
// คืน { data: SkillOption[] } พร้อม category และ level_descriptions["1".."5"]
export function fetchPublicSkills(params = {}) // params: { category?, q? }
```

### 2.3 `resources/js/api/endpoints/jobRoles.js` (มีอยู่แล้ว)
- ใช้ฟังก์ชัน `fetchPublicJobRoles(params = {})` ที่มีอยู่แล้วใน [jobRoles.js](file:///Users/mac/workspaces/IT-Job-Path/resources/js/api/endpoints/jobRoles.js)

### 2.4 ไฟล์ Mock Data (`resources/js/mocks/`)
- `employer-job-postings.json` — คัดลอกจาก `docs/api/employer-job-postings.md` (มีตัวอย่างครบทุกสถานะ `draft`, `pending`, `approved`, `rejected`, `closed` และอย่างน้อย 1 รายการที่ `is_expired: true`)
- `employer-job-posting-detail.json` — คัดลอกจาก `docs/api/employer-job-postings.md`
- `skills.json` — คัดลอกจาก `docs/api/skills.md` (อย่างน้อย 2–3 หมวดหมู่พร้อม `level_descriptions` ครบ 1–5)

---

## 3. Shared Utilities และ Enum Options (`resources/js/utils/jobPosting.js`)

สร้าง Utility กลาง 1 ไฟล์ใน Ticket 4 เพื่อให้ `FE-A` และ `FE-B` แสดงผลตัวเลข วันที่ สถานะ และตัวเลือก Enum ตรงกัน 100%:

| Export | หน้าที่และรูปแบบผลลัพธ์ |
|---|---|
| `formatSalary(min, max)` | `null, null` → `"เงินเดือนตามตกลง"`<br>`min, null` → `"เริ่มต้น 28,000 บาท"`<br>`null, max` → `"สูงสุดไม่เกิน 45,000 บาท"`<br>`min === max` → `"30,000 บาท"`<br>`min, max` → `"30,000 – 45,000 บาท"` |
| `formatThaiDate(iso)` | แปลง ISO-8601 เป็นวันที่ไทยอ่านง่าย เช่น `"28 ก.พ. 2570"` (หรือ `"—"` เมื่อเป็น `null`) |
| `toDateInputValue(iso)` | แปลง ISO-8601 (`"2027-02-28T23:59:59+07:00"`) → `"2027-02-28"` สำหรับ `<input type="date">` (คืน `""` เมื่อเป็น `null`) |
| `statusBadgeVariant(statusValue)` | แปลงค่าสถานะเป็น variant ของ `<x-ui.badge>`:<br>`draft` → `'neutral'`, `pending` → `'warning'`, `approved` → `'success'`, `rejected` → `'danger'`, `closed` → `'primary'` |
| `EMPLOYMENT_TYPE_OPTIONS` | 5 ตัวเลือกตรงกับ `App\Enums\EmploymentType` (`full_time`, `part_time`, `contract`, `internship`, `cooperative`) |
| `WORK_MODE_OPTIONS` | 3 ตัวเลือกตรงกับ `App\Enums\WorkMode` (`onsite`, `hybrid`, `remote`) |
| `SKILL_LEVEL_OPTIONS` | 5 ระดับตรงกับ `App\Enums\SkillLevel` (`1`–`5` พร้อมชื่อย่อและชื่อเต็ม) |

---

## 4. สัญญา UI Component ใหม่ (`<x-ui.select>`)

ไฟล์ `resources/views/components/ui/select.blade.php` ต้องใช้ Props และ Accessibility Pattern เดียวกับ [`input.blade.php`](file:///Users/mac/workspaces/IT-Job-Path/resources/views/components/ui/input.blade.php):

```blade
@props([
    'id',
    'name' => null,
    'label',
    'hint' => null,
    'error' => null,
    'errorBind' => null, // Alpine expression เช่น "errors.job_role_id"
    'required' => false,
])
```

- ใช้ Semantic Tokens (`border-input`, `bg-surface`, `text-foreground`, `focus-visible:outline-ring`, `aria-[invalid=true]:border-danger`, `disabled:bg-muted`) ห้ามใช้สี Hex ดิบ
- เมื่อมี `errorBind` ต้องผูก `x-bind:aria-invalid`, `x-on:change="{{ $errorBind }} = ''"` และ `<p role="alert" x-show="{{ $errorBind }}" x-text="{{ $errorBind }}" x-cloak>`
- รับ `<option>` หรือ `<optgroup>` ผ่าน `{{ $slot }}` เพื่อให้รองรับทั้ง Dropdown ธรรมดาและ Dropdown แบบแบ่งหมวดสายงาน

---

## 5. ข้อตกลงแต่ละหน้าจอและ Component

### 5.1 หน้าภาพรวมแดชบอร์ด (`dashboard.blade.php` + `employerDashboard.js` — `FE-A`)
- เรียก `listEmployerJobPostings({ per_page: 5 })` เพื่อดึงทั้ง `meta.status_counts` และรายการประกาศล่าสุด 5 รายการใน Request เดียว
- แสดงการ์ดตัวเลขสรุป (ทั้งหมด / เผยแพร่แล้ว / รอตรวจสอบ / ฉบับร่าง / ไม่อนุมัติ) โดยคลิกที่การ์ดเพื่อลิงก์ไปยัง `/employer/job-postings?status=<status>` ได้ทันที
- แสดงปุ่มลัด **"สร้างประกาศงานใหม่"** (ซ่อนเมื่อบริษัทเป็น `rejected`) และรายการประกาศล่าสุดพร้อมลิงก์ *"ดูทั้งหมด"*

### 5.2 หน้ารายการประกาศงานของฉัน (`job-postings/index.blade.php` + `employerJobPostingList.js` — `FE-A`)
- **Layout:** ใช้ **Card List เรียงแนวตั้ง** (Responsive ทุกขนาดหน้าจอ ไม่ใช้ `<table>`)
- **URL State Sync:**
  - อ่านค่าเริ่มต้นของ `status`, `q`, `page` จาก `window.location.search` ใน `init()`
  - ทุกครั้งที่เปลี่ยนแท็บสถานะ ค้นหา (debounce 300ms) หรือเปลี่ยนหน้า ให้ซิงค์กลับลง URL ด้วย `window.history.replaceState(null, '', url)`
- **6 แท็บสถานะ:** `ทั้งหมด`, `ฉบับร่าง`, `รอตรวจสอบ`, `เผยแพร่แล้ว`, `ไม่อนุมัติ`, `ปิดรับสมัคร` แสดงตัวเลขจาก `meta.status_counts` เสมอ
- **ข้อมูลบนการ์ด:** ชื่อตำแหน่งงาน, กลุ่มตำแหน่งงาน, ป้ายสถานะ (`<x-ui.badge>`), ป้าย `"หมดเขตรับสมัครแล้ว"` (`variant="warning"`) เมื่อ `status.value === 'approved' && is_expired === true`, เงินเดือนจาก `formatSalary()`, รูปแบบงาน/สถานที่, จำนวนอัตรา, จำนวนทักษะ, และกล่องแจ้งเหตุผล `rejection_reason` เมื่อ `status.value === 'rejected'`
- **ตารางปุ่มดำเนินการตามสิทธิ์บริษัทและสถานะประกาศ:**

| สถานะประกาศ | บริษัท `approved` | บริษัท `pending` | บริษัท `rejected` |
|---|---|---|---|
| `draft` | แก้ไข, ส่งขออนุมัติ, คัดลอก, ลบ | แก้ไข, คัดลอก, ลบ *(ปุ่มส่ง disable พร้อม tooltip/ข้อความ)* | ลบ |
| `rejected` | แก้ไข, ส่งขออนุมัติ, คัดลอก, ลบ | แก้ไข, คัดลอก, ลบ *(ปุ่มส่ง disable)* | ลบ |
| `pending` | แก้ไข, ดึงกลับเป็นร่าง, คัดลอก, ลบ | แก้ไข, ดึงกลับเป็นร่าง, คัดลอก, ลบ | ลบ |
| `approved` | แก้ไข, ปิดรับสมัคร, คัดลอก, ลบ | *(ไม่เกิด)* | ลบ |
| `closed` | คัดลอกสร้างประกาศใหม่, ลบ | *(ไม่เกิด)* | ลบ |

- **Confirmation Modals (`<x-ui.modal>`):** ใช้ native `<dialog>` เปิดด้วย `.showModal()` สำหรับ **ดึงกลับเป็นฉบับร่าง**, **ปิดรับสมัคร** และ **ลบประกาศ** พร้อม loading state บนปุ่มยืนยัน และแสดงผลผ่าน `$store.toast` (หากกดปุ่มลัด `/submit` แล้วได้ `422` ให้แสดงข้อความแจ้งเตือนพร้อมลิงก์พาไปหน้าแก้ไข)

### 5.3 หน้าฟอร์มสร้าง / แก้ไข (`create.blade.php`, `edit.blade.php`, `job-posting-form.blade.php`, `employerJobPostingForm.js` — `FE-B`)
- **โครงสร้างฟอร์มหน้าเดียว 3 Section:**
  1. **Section 1 — ข้อมูลตำแหน่งงานและรายละเอียด:** `title`, `job_role_id` (`<x-ui.select>` จัด `<optgroup>` ตาม `category.name`), `employment_type`, `work_mode`, `positions`, `description` (`<x-ui.textarea>` + ตัวนับ `X / 10,000` ตัวอักษร + hint แนะนำให้ระบุช่องทางติดต่อ/วิธีสมัครงาน)
  2. **Section 2 — ค่าตอบแทน สถานที่ และกำหนดรับสมัคร:** `salary_min`, `salary_max` (แสดงตัวอย่างข้อความผลลัพธ์จาก `formatSalary()` แบบ Real-time), `location`, `expires_at` (`<input type="date">`, แปลงผ่าน `toDateInputValue()` ตอนโหลดโหมดแก้ไข)
  3. **Section 3 — ทักษะที่ต้องการและระดับความเชี่ยวชาญ (1–5) แบบ Inline Panel:**
     - **ส่วนค้นหาและเพิ่มทักษะ:** ช่องค้นหา + ตัวกรองหมวดหมู่ (`ทั้งหมด` + 6 หมวดจากข้อมูล API) แสดงรายการทักษะให้คลิก `"+ เพิ่ม"` (รายการที่เลือกแล้วให้แสดงสถานะ `"เลือกแล้ว"` และกดซ้ำไม่ได้, เมื่อครบ `15` รายการให้ disable ปุ่มเพิ่มพร้อมแจ้งเตือน)
     - **ส่วนรายการทักษะที่เลือก (`selectedSkills`):** แสดงตัวนับ `X / 15` พร้อมตัวบ่งชี้ว่ามีทักษะจำเป็นแล้วกี่รายการ — แต่ละแถวมี:
       - ชื่อทักษะ + หมวดหมู่ + ป้ายเตือนกรณี `is_available === false`
       - ปุ่ม/กลุ่มตัวเลือกเลือกระดับ **`1`–`5`** (default `3`) พร้อม **กล่องแสดงคำอธิบาย `level_descriptions[required_level]`** ของทักษะนั้นอัปเดตทันทีเมื่อคลิกเปลี่ยนระดับ
       - สวิตช์/ปุ่มเลือก `ทักษะจำเป็น (is_required = true)` vs `พิจารณาเป็นพิเศษ (false)` (default `true`)
       - ปุ่มลบแถว (`type="button"`, `aria-label="ลบทักษะ ..."`)
- **โหมดคัดลอก (`/employer/job-postings/create?from={id}`):**
  - โหลด Master Data (`fetchPublicJobRoles`, `fetchPublicSkills`) ขนานกับ `getEmployerJobPosting(fromId)` ด้วย `Promise.all`
  - นำข้อมูลมาเติมลงฟอร์มโดย **ล้าง `expires_at = ""`** และกรอง `job_role` / `skills` ที่ `is_available === false` ออกอัตโนมัติ (ถ้ามีรายการถูกกรองออก ให้แจ้งผ่าน `$store.toast.show({ variant: 'warning', ... })`)
- **เงื่อนไขป้องกันพิเศษ:**
  - บริษัท `rejected` → ไม่แสดงฟอร์ม แสดงการ์ดแจ้งเตือนและปุ่มกลับหน้ารายการ
  - โหมด `edit` ที่ประกาศเป็น `closed` → ไม่แสดงฟอร์ม แสดงข้อความว่าปิดรับสมัครแล้วพร้อมปุ่มลัดไป `/employer/job-postings/create?from={id}`
  - โหมด `edit` ที่ประกาศเป็น `approved` → แสดงแถบแจ้งเตือนด้านบนฟอร์ม **และ** เมื่อกดบันทึก/ส่ง ให้เปิด `<x-ui.modal>` ยืนยันก่อนยิง `PUT` ว่า *"ประกาศจะถูกซ่อนจากหน้าเว็บไซต์ชั่วคราวเพื่อรอผู้ดูแลระบบตรวจสอบใหม่"*
  - โหมด `edit` ที่ประกาศมี `rejection_reason` → แสดงกล่องเหตุผลที่ถูกปฏิเสธไว้ด้านบนฟอร์มให้อ่านประกอบการแก้ไข
- **Unsaved Changes (`beforeunload`):**
  - เก็บ `isDirty` (ตั้งเป็น `true` เมื่อผู้ใช้แก้ไขค่าในฟอร์มหลังจากโหลดเสร็จ และรีเซ็ตเป็น `false` ก่อน redirect หลังบันทึกสำเร็จ)
  - ผูก `window.addEventListener('beforeunload', ...)` เมื่อ `isDirty === true`
- **การจัดการ Validation Error (`422`) และหลังบันทึกสำเร็จ:**
  - ใช้ `firstErrors(err.errors)` และ `focusFirstError(errors, FIELD_ORDER)` จาก [`form.js`](file:///Users/mac/workspaces/IT-Job-Path/resources/js/utils/form.js)
  - Error ระดับแถวของทักษะ (เช่น `skills`, `skills.0.skill_id`, `skills.0.required_level`) ต้องแสดงข้อความชัดเจนใต้ส่วน Skill Picker และเน้นแถวที่มีปัญหา
  - เมื่อ `POST`/`PUT` สำเร็จ: ตั้ง `isDirty = false` → เรียก `setFlash({ message: res.message, variant: 'success' })` → `window.location.assign('/employer/job-postings')`

---

## 6. การลงทะเบียน Alpine Components (`resources/js/app.js`)

เพื่อลด Conflict ระหว่าง `FE-A` และ `FE-B` ให้ตั้งชื่อ Component ตรงตามตารางนี้:

| ชื่อใน `Alpine.data(...)` | ไฟล์ต้นทาง | เจ้าของ |
|---|---|---|
| `employerDashboard` | `resources/js/components/employerDashboard.js` | `FE-A` |
| `employerJobPostingList` | `resources/js/components/employerJobPostingList.js` | `FE-A` |
| `employerJobPostingForm` | `resources/js/components/employerJobPostingForm.js` | `FE-B` |

---

## 7. Checklist ก่อนเปิด PR ฝั่ง Frontend

- [ ] รองรับครบ 4 UI States (`loading`, `empty`, `error`, `ready`) ทุกหน้า
- [ ] ใช้ `x-text` เสมอ (ห้ามใช้ `x-html` กับข้อมูลจาก API/ผู้ใช้) และแสดง `description` ด้วย `whitespace-pre-line`
- [ ] ห้ามใส่สี Hex ดิบ (ใช้ Semantic Tokens จาก `@theme` ใน `resources/css/app.css`)
- [ ] ปุ่มที่ไม่ใช่ Submit ระบุ `type="button"` ทุกปุ่ม, ฟอร์มทุกช่องมี `<label for>` + `aria-invalid` + `role="alert"`, Modal ใช้ `<x-ui.modal>`
- [ ] รัน `docker compose run --rm node npm run format:check` และ `docker compose run --rm node npm run build` ผ่านโดยไม่มี Error
