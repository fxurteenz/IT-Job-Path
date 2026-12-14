## สรุปสิ่งที่ทำ (Summary)
<!-- อธิบายสั้นๆ ว่า PR นี้เพิ่ม/แก้ไขอะไร และเกี่ยวข้องกับ Ticket ไหน -->

## ประเภทงาน (Scope)
- [ ] Backend (`app/`, `database/`, `routes/api.php`, `tests/`)
- [ ] Frontend (`resources/views/`, `resources/js/`, `resources/css/`, `routes/web.php`)
- [ ] API Contract / Mock (`docs/api/`, `resources/js/mocks/`)
- [ ] Infrastructure / Docs (`docker/`, `docs/`)

## การเปลี่ยนแปลงฐานข้อมูล (Database Changes)
- [ ] ไม่มี Migration ใหม่
- [ ] มี Migration ใหม่ (ต้องแนบหรืออัปเดต SQL สำหรับ deploy บน Shared Hosting)

## Checklist ก่อนขอ Review
- [ ] รัน Code Style ผ่านแล้ว (`composer lint:test` สำหรับ BE / `npm run format:check` สำหรับ FE)
- [ ] รัน Test ผ่านแล้ว (`php artisan test` สำหรับ BE / `npm run build` สำหรับ FE)
- [ ] ถ้ามีการเพิ่ม/แก้ API endpoint ได้อัปเดตไฟล์สัญญาใน `docs/api/` และแจ้งอีกทีมแล้ว
- [ ] ตรวจสอบสถานะ Loading / Empty / Error บนหน้าจอแล้ว (กรณีงาน FE)
