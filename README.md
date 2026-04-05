# Pawn Shop Management System (Pro Version)

ระบบจัดการโรงรับจำนำ รุ่น Pro พัฒนาด้วย PHP, MySQL และ Bootstrap 5

## คุณสมบัติเด่น (Pro Version)
- **สิทธิ์การใช้งาน (Role-Based Access):**
  - **Admin:** จัดการได้ทุกอย่าง รวมถึงจัดการผู้ใช้และดู Log
  - **Employee:** เพิ่มข้อมูลลูกค้า, รับจำนำ, ต่อดอก, ไถ่ถอน
  - **Executive:** ดูข้อมูลและรายงานได้อย่างเดียว (View-Only)
- **ระบบ Audit Logs:** บันทึกทุกกิจกรรมสำคัญในระบบเพื่อความโปร่งใส
- **รายงานขั้นสูง:** แยกรายวัน/รายเดือน พร้อมระบบกรองปีและเดือน
- **AJAX Search:** ค้นหาลูกค้าและตั๋วจำนำได้รวดเร็วโดยไม่ต้องโหลดหน้าใหม่
- **Premium UI:** ระบบ Sidebar พร้อมรองรับการใช้งานบนมือถือ

## วิธีการติดตั้ง
1. **ฐานข้อมูล:** Import ไฟล์ `database.sql` เข้าสู่ phpMyAdmin (ฐานข้อมูลชื่อ `pawn_system`)
2. **การตั้งค่า:** ตรวจสอบไฟล์ `config/db.php`
3. **การเข้าใช้งาน:**
   - **Username:** `admin` / **Password:** `123456` (Admin)
   - **Username:** `staff1` / **Password:** `123456` (Employee)
   - **Username:** `exec1` / **Password:** `123456` (Executive)

---
*พัฒนาโดย Antigravity AI*
