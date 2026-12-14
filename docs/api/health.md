# Health & System Status

> สถานะสัญญา: `Implemented`

---

## 1. `GET /api/v1/health` — ตรวจสอบสถานะการทำงานของ API

- **สิทธิ์การเข้าถึง:** `Public`

### Success Response (`200 OK`)

```json
{
  "data": {
    "status": "ok",
    "app": "IT-Job-Path",
    "version": "v1",
    "timestamp": "2026-12-14T21:00:00+07:00"
  }
}
```
