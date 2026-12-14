# IT-Job-Path

แพลตฟอร์มประกาศงานและวิเคราะห์ทักษะที่ผู้ประกอบการต้องการตามกลุ่มสายอาชีพ (Job Role & Skill Demand Analytics) สำหรับมหาวิทยาลัย พัฒนาด้วยสถาปัตยกรรม **API-First** เพื่อแยกขอบเขตการทำงานของทีม **Backend** และ **Frontend** อย่างชัดเจน

## Tech Stack

- **Backend:** Laravel 13, PHP 8.4 (รองรับ PHP 8.3+), Laravel Sanctum (SPA Cookie Auth), MySQL 8.0
- **Frontend:** Blade (Page Shell & `<x-ui.*>` Design System), Alpine.js 3, Tailwind CSS v4, Vite
- **Dev Environment:** Docker Compose (`php:8.4-apache`, `mysql:8.0`, `phpmyadmin:5`, `node:24-alpine`)
- **Code Style:** Laravel Pint (PHP), Prettier + Blade & Tailwind Plugins (Views/JS/CSS)

## เอกสารสำคัญของโปรเจกต์

- [สถาปัตยกรรมระบบ โครงสร้างฐานข้อมูล และแนวทาง Deploy ผ่าน FTP (`docs/ARCHITECTURE.md`)](./docs/ARCHITECTURE.md)
- [มาตรฐานการเขียนโค้ดฝั่ง BE และ FE (`docs/CONVENTIONS.md`)](./docs/CONVENTIONS.md)
- [รูปแบบ API Response กลาง และขั้นตอนทำ Mock Data (`docs/api/README.md`)](./docs/api/README.md)
- [ขั้นตอนการติดตั้ง Docker, Git Branching และการเปิด PR (`CONTRIBUTING.md`)](./CONTRIBUTING.md)

## เริ่มต้นใช้งานอย่างรวดเร็ว (Quick Start)

```bash
cp .env.example .env
docker compose up -d --build
docker compose exec app composer install
docker compose exec app php artisan key:generate
docker compose exec app php artisan migrate --seed
```

- เว็บแอปพลิเคชัน: http://localhost:8000
- ตรวจสอบสถานะ API: http://localhost:8000/api/v1/health
- phpMyAdmin: http://localhost:8080 (`itjobpath` / `secret`)
