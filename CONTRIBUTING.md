# คู่มือการทำงานร่วมกันของทีม (Contributing Guide)

เอกสารนี้อธิบายขั้นตอนการติดตั้งสภาพแวดล้อมพัฒนา (Docker), รูปแบบการใช้ Git Branch, การตั้งชื่อ Commit และขั้นตอนเปิด Pull Request สำหรับทีม **Backend** และ **Frontend**

---

## 1. การติดตั้งโปรเจกต์บนเครื่องพัฒนา (First-Time Setup)

สิ่งที่ต้องมีบนเครื่อง: **Docker Desktop** และ **Git** (ไม่จำเป็นต้องติดตั้ง PHP, Composer หรือ MySQL บนเครื่องโดยตรง)

```bash
# 1. คัดลอกไฟล์ตั้งค่าเริ่มต้น
cp .env.example .env

# 2. สร้างและรัน Container ทั้งหมด (PHP 8.4 + Apache, MySQL 8.0, phpMyAdmin, Node 24 Vite)
docker compose up -d --build

# 3. ติดตั้ง PHP Dependencies และสร้าง Application Key
docker compose exec app composer install
docker compose exec app php artisan key:generate

# 4. สร้างตารางฐานข้อมูลทั้งหมดพร้อมข้อมูลตัวอย่างเริ่มต้น
docker compose exec app php artisan migrate --seed
```

### ช่องทางเข้าใช้งานบนเครื่อง (Local URLs)

| บริการ | URL | รายละเอียด |
|---|---|---|
| เว็บแอปพลิเคชัน + API | http://localhost:8000 | Apache + Laravel (`/api/v1/health`) |
| Vite Dev Server (HMR) | http://localhost:5173 | โหลด CSS/JS อัตโนมัติขณะพัฒนา |
| phpMyAdmin | http://localhost:8080 | Server: `mysql`, User: `itjobpath`, Password: `secret` |

### บัญชีตัวอย่างจาก DatabaseSeeder (เฉพาะ Dev)

- **Admin:** `admin@itjobpath.local` / รหัสผ่าน: `password`
- **Employer (อนุมัติแล้ว):** `hr@techcorp.local` / รหัสผ่าน: `password`

---

## 2. คำสั่งที่ใช้บ่อยระหว่างพัฒนา

```bash
# รัน Artisan command (เช่น สร้าง Controller / Migration / Action)
docker compose exec app php artisan <command>

# รัน Automated Tests ฝั่ง Backend
docker compose exec app php artisan test

# ตรวจและจัดรูปแบบโค้ด PHP (Laravel Pint)
docker compose exec app composer lint
docker compose exec app composer lint:test

# ตรวจและจัดรูปแบบโค้ด Blade / JS / CSS (Prettier)
docker compose run --rm node npm run format
docker compose run --rm node npm run format:check

# ทดสอบ Build Production Assets ฝั่ง Frontend
docker compose run --rm node npm run build
```

---

## 3. Git Branching Strategy

โปรเจกต์ใช้ระบบ **2 Main Branches + Feature Branches**:

- `main` — โค้ดที่พร้อมใช้งานจริงบน Production เท่านั้น (ห้าม push ตรง)
- `develop` — สาขากลางสำหรับรวมงานของทีม FE และ BE ในแต่ละรอบพัฒนา (ห้าม push ตรง)
- สาขางานย่อยแตกออกจาก `develop` ตามรูปแบบชื่อ:
  - `feature/<short-description>` เช่น `feature/be-job-posting-approval`, `feature/fe-job-role-stats-page`
  - `fix/<short-description>` เช่น `fix/be-median-level-empty-bucket`
  - `docs/<short-description>` เช่น `docs/api-job-postings-contract`
  - `hotfix/<short-description>` (แตกจาก `main` เฉพาะกรณีแก้บั๊กเร่งด่วนบน Production แล้ว merge กลับทั้ง `main` และ `develop`)

---

## 4. มาตรฐานข้อความ Commit (Conventional Commits)

ใช้รูปแบบ `<type>(<scope>): <คำอธิบายสั้นกระชับ>` (เขียนคำอธิบายเป็นภาษาอังกฤษหรือภาษาไทยก็ได้ แต่ให้สื่อความหมายชัดเจน):

- `feat(api): add job role skill summary endpoint`
- `feat(ui): create public job role skill explorer page`
- `fix(stats): recalculate both old and new job role when role changes`
- `docs(api): define request and response contract for employer job postings`
- `style: format files with pint and prettier`
- `refactor(actions): extract median calculation helper`
- `test(auth): cover role middleware forbidden response`
- `chore(docker): configure apache rewrite and php ini limits`

---

## 5. ขั้นตอนการเปิด Pull Request (PR) และการ Review

1. **ตกลง API Contract ก่อนเริ่มงานคู่ขนาน:** หากฟีเจอร์เกี่ยวข้องทั้งสองทีม ให้เปิด PR เล็กๆ แก้ไข `docs/api/<feature>.md` เข้า `develop` ก่อน เพื่อให้ FE นำ JSON ตัวอย่างไปทำ Mock ใน `resources/js/mocks/` ได้ทันที
2. **อัปเดตโค้ดล่าสุด:** ดึง `develop` ล่าสุดมารวม (`git pull --rebase origin develop`) และตรวจสอบว่าไม่มี Conflict
3. **ตรวจคุณภาพก่อน Push:**
   - งาน BE: รัน `composer lint:test` และ `php artisan test` ผ่านทั้งหมด
   - งาน FE: รัน `npm run format:check` และ `npm run build` ผ่านโดยไม่มี Error
4. **เปิด PR เข้า `develop`:** กรอกรายละเอียดตามแบบฟอร์ม PR Template และขอ Review อย่างน้อย **1 คน** ตามที่กำหนดใน `.github/CODEOWNERS` (BE ตรวจไฟล์ PHP, FE ตรวจไฟล์ Views/JS/CSS)
