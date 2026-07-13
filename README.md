# 🛣 JalanAnku – Sistem Informasi Pemantauan Kondisi Jalan Rusak

**Author:** Jesika Amelia – NIM 24416257201033  
**Universitas:** UBP Karawang – Prodi Sistem Informasi

---

## 📁 Struktur Folder

```
JALANANKU/
├── assets/
│   ├── css/style.css          ← CSS utama (tampilan sesuai mockup)
│   ├── js/main.js             ← JavaScript (Maps, Chart, Modal, Upload)
│   ├── img/logo.png           ← Logo UBP Karawang
│   └── uploads/
│       ├── laporan/           ← Foto dari warga
│       └── penanganan/        ← Foto dari petugas
├── config/
│   └── database.php           ← Koneksi MySQL + helper functions
├── includes/
│   ├── header.php             ← HTML head + topbar + sidebar loader
│   ├── footer.php             ← Script tags + penutup HTML
│   └── sidebar.php            ← Navigasi sidebar (otomatis per role)
├── admin/
│   ├── index.php              ← Dashboard Admin
│   ├── laporan.php            ← Kelola semua laporan + modal update
│   ├── verifikasi.php         ← Proses update status laporan
│   ├── petugas.php            ← Daftar petugas lapangan
│   ├── statistik.php          ← Grafik & statistik laporan
│   └── ekspor.php             ← Ekspor laporan ke CSV
├── petugas/
│   ├── index.php              ← Dashboard Petugas + tugas
│   ├── tugas.php              ← Redirect ke index
│   └── update_penanganan.php  ← Proses update progress tugas
├── warga/
│   ├── index.php              ← Dashboard Warga
│   ├── buat_laporan.php       ← Form buat laporan + upload foto + pick map
│   ├── peta_laporan.php       ← Peta Google Maps interaktif
│   ├── riwayat.php            ← Riwayat laporan sendiri
│   ├── notifikasi.php         ← Notifikasi status laporan
│   └── detail_laporan.php     ← Detail laporan + timeline penanganan
├── api/
│   ├── get_laporan.php        ← JSON marker peta + data chart
│   ├── get_notifications.php  ← JSON count notifikasi (polling)
│   └── update_status.php      ← AJAX update status laporan
├── auth/
│   ├── login.php              ← Halaman login (split-screen sesuai mockup)
│   ├── register.php           ← Halaman daftar akun
│   ├── proses_login.php       ← Validasi & proses login
│   ├── proses_register.php    ← Proses registrasi
│   └── logout.php             ← Hapus session & redirect
├── sql/
│   └── database.sql           ← Schema + seed data demo
└── index.php                  ← Redirect ke dashboard/login
```

---

## 🚀 Cara Install

### 1. Persiapan
- **XAMPP / WAMP / LAMP** (PHP 8.x + MySQL)
- Aktifkan **mod_rewrite** di Apache

### 2. Copy file
```
Salin folder jalanku ke: C:/xampp/htdocs/jalananku
```

### 3. Buat database
```sql
-- Di phpMyAdmin atau MySQL CLI:
SOURCE /path/to/sql/database.sql
```
Atau buat database `jalananku_db` lalu import file `sql/database.sql`.

### 4. Konfigurasi
Edit `config/database.php`:
```php
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');          // password MySQL Anda
define('DB_NAME', 'jalananku_db');
define('BASE_URL', 'http://localhost/jalananku');
```

### 5. Google Maps API
Edit `includes/footer.php` baris terakhir:
```
src="...?key=AIzaSyDVVuH6HRqZauOv8bvoaLop13GHMeq0gZw"
```
Dapatkan API Key gratis di: https://console.cloud.google.com

### 6. Buka browser
```
http://localhost/jalananku
```

---

## 🔑 Akun Demo

| Role    | Email                  | Password   |
|---------|------------------------|------------|
| Admin   | admin@jalananku.id       | password   |
| Warga   | warga@jalananku.id       | password   |
| Petugas | petugas@jalananku.id     | password   |

---

## 🛠 Teknologi

| Layer     | Teknologi                        |
|-----------|----------------------------------|
| Backend   | PHP 8.x (native, tanpa framework)|
| Database  | MySQL (via MySQLi)               |
| Frontend  | HTML5, CSS3, JavaScript (ES6+)   |
| Maps      | Google Maps JavaScript API       |
| Chart     | Chart.js 4.x (CDN)               |
| Upload    | PHP move_uploaded_file()         |

---

## 📌 Fitur Lengkap

**Warga:**
- Dashboard dengan stat cards, peta mini, tabel laporan, chart bulan, notifikasi
- Buat laporan dengan upload foto + pick lokasi di peta
- Peta laporan interaktif dengan marker berwarna per status
- Riwayat laporan dengan filter status
- Detail laporan + timeline penanganan
- Notifikasi real-time (polling 30 detik)

**Admin:**
- Dashboard monitoring lengkap (6 stat cards)
- Kelola laporan (update status, tugaskan petugas, upload foto penanganan)
- Halaman petugas
- Statistik dengan 3 grafik (bar bulan, doughnut status, bar kategori)
- Ekspor data CSV

**Petugas:**
- Dashboard tugas lapangan
- Update progress penanganan + upload foto
- Status otomatis sync ke laporan utama
