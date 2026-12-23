# คู่มือ Deploy MODFST-Server และตั้งค่าแอดมิน

## 1. ตัวแปรสภาพแวดล้อม (Environment Variables)

### กรณีใช้ MySQL (โฮสติ้งทั่วไป / Railway MySQL / Hostinger)
- `DB_HOST` — Host ของ MySQL
- `DB_NAME` — ชื่อฐานข้อมูล
- `DB_USER` — ชื่อผู้ใช้ MySQL
- `DB_PASS` — รหัสผ่าน MySQL
- `APP_SECRET` — ข้อความสุ่มยาวอย่างน้อย 32 ตัวอักษร (สร้างได้ด้วย `openssl rand -hex 32`)

### กรณีใช้ SQLite (ทดสอบเร็ว / Render Free Web Service)
- `DB_DRIVER=sqlite`
- `DB_SQLITE_PATH=/var/lib/modfst/modfst.sqlite`
- `APP_SECRET` — ข้อความสุ่มยาวอย่างน้อย 32 ตัวอักษร

---

## 2. วิธี Deploy ขึ้น Render (ฟรี)
1. Push โค้ดที่มี `Dockerfile` ขึ้น GitHub
2. เข้า [render.com](https://render.com) → **New +** → **Web Service** → เชื่อมต่อรีโป `MODFST-Server`
3. เลือก Environment: **Docker**
4. เพิ่ม Environment Variables:
   - `APP_SECRET`: ใส่ค่าสุ่ม 32+ ตัวอักษร (เช่น `modfst_prod_secret_key_change_me_1234567890`)
   - `DB_DRIVER`: `sqlite` (หรือใส่ค่า MySQL `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` ถ้ามีฐานข้อมูล MySQL ภายนอก)
   - `DB_SQLITE_PATH`: `/var/lib/modfst/modfst.sqlite`
   - `ADMIN_USERNAME`: ชื่อผู้ใช้แอดมินเริ่มต้น (เช่น `modfst`)
   - `ADMIN_PASSWORD`: รหัสผ่านแอดมินเริ่มต้น (เช่น `modfst` — แนะนำให้ตั้งรหัสที่ปลอดภัย)
5. กด **Deploy Web Service** แล้วนำ URL ที่ได้ (เช่น `https://modfst-server.onrender.com`) ไปกรอกในช่อง **Server Base URL** ของแอป APK

---

## 3. วิธีสร้างบัญชีแอดมิน (Username / Password)

### สำหรับ MySQL
1. รันไฟล์ `schema.sql` ใน phpMyAdmin หรือ SQL Console
2. สร้างคำสั่ง SQL สำหรับแอดมินด้วย PHP:
   ```bash
   php scripts/make_admin_sql.php admin 'YourStrongPassword123!'
   ```
3. นำคำสั่ง `INSERT INTO admins ...` ที่ได้ไปรันใน MySQL (หรือแก้รหัสผ่านใน `setup_admin.sql` แล้วรัน)

### สำหรับ SQLite
รันคำสั่ง `INSERT INTO admins (username, password_hash) VALUES (...);` ในไฟล์ SQLite ที่กำหนดไว้ใน `DB_SQLITE_PATH`
