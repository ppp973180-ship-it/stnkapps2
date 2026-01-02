# SAMSAT STNK Web Application

Aplikasi Web-Based untuk manajemen pelayanan SAMSAT STNK dengan fitur reminder otomatis dan laporan komprehensif.

## Fitur Utama

### 1. Manajemen Kendaraan
- CRUD lengkap untuk data kendaraan
- Pencarian berdasarkan nomor polisi, merk, atau pemilik
- Pagination untuk efisiensi loading
- Integrasi WhatsApp untuk kontak cepat

### 2. Pencatatan SAMSAT
- Dua jenis pelayanan: Tahunan dan 5 Tahunan
- Penghitungan otomatis tanggal jatuh tempo
- Status real-time: Aktif, Perpanjangan, Jatuh Tempo
- Filter berdasarkan jenis, status, merk, tahun, dan bulan jatuh tempo

### 3. Sistem Reminder Otomatis
- Pengecekan otomatis setiap 30 detik
- Notifikasi pop-up untuk kendaraan yang mendekati jatuh tempo
- Alarm suara untuk peringatan
- Tampilan jumlah hari sampai jatuh tempo

### 4. Laporan Komprehensif
- Filter multi-kriteria (jenis, status, merk, tahun, bulan)
- Statistik real-time di dashboard
- Export ke PDF dan Excel
- Tampilan print-friendly

### 5. Manajemen User
- Role-based access control (Admin & Operator)
- Session management yang aman
- Password hashing dengan bcrypt

## Persyaratan Sistem

- PHP 7.4 atau lebih tinggi
- MySQL 5.7 atau lebih tinggi
- Apache/Nginx web server
- Composer (untuk dependency management)
- XAMPP (untuk development local)

## Instalasi

### 1. Clone atau Download Project
```bash
cd c:/xampp/htdocs/
git clone [repository-url] stnkapps
# atau extract zip file ke folder stnkapps
```

### 2. Setup Database
```sql
-- Import database schema
mysql -u root -p < database/schema.sql

-- Import sample data (optional)
mysql -u root -p < database/sample_data.sql
```

### 3. Install Dependencies
```bash
cd stnkapps
composer install
```

### 4. Konfigurasi Database
Edit file `config/database.php` dan sesuaikan dengan setting MySQL Anda:
```php
private $host = 'localhost';
private $db_name = 'samsat_stnk';
private $username = 'root';
private $password = '';
```

### 5. Setup Virtual Host (Optional)
Tambahkan ke file `httpd-vhosts.conf`:
```apache
<VirtualHost *:80>
    DocumentRoot "C:/xampp/htdocs/stnkapps"
    ServerName stnkapps.local
    <Directory "C:/xampp/htdocs/stnkapps">
        AllowOverride All
        Require all granted
    </Directory>
</VirtualHost>
```

Edit file `hosts` dan tambahkan:
```
127.0.0.1 stnkapps.local
```

### 6. Akses Aplikasi
- URL: `http://localhost/stnkapps/` atau `http://stnkapps.local/`
- Login default:
  - Username: `admin`
  - Password: `admin123`
  - Role: Admin
  
  - Username: `operator`
  - Password: `admin123`
  - Role: Operator

## Struktur Project

```
stnkapps/
├── assets/
│   ├── css/
│   ├── js/
│   ├── images/
│   └── audio/
├── classes/
│   ├── UserService.php
│   ├── VehicleService.php
│   └── SamsatService.php
├── config/
│   ├── database.php
│   └── session.php
├── database/
│   ├── schema.sql
│   └── sample_data.sql
├── reports/
│   ├── index.php
│   ├── export-pdf.php
│   └── export-excel.php
├── samsat/
│   ├── index.php
│   └── create.php
├── vehicles/
│   ├── index.php
│   ├── create.php
│   └── edit.php
├── vendor/
├── composer.json
├── dashboard.php
├── index.php
└── logout.php
```

## Teknologi yang Digunakan

### Backend
- **PHP Native** dengan OOP approach
- **MySQL** untuk database
- **PDO** untuk database connection
- **Composer** untuk dependency management

### Frontend
- **Bootstrap 5** untuk responsive UI
- **jQuery** untuk AJAX dan DOM manipulation
- **Font Awesome** untuk icons
- **Sweet Alert 2** untuk user notifications

### Libraries
- **TCPDF** untuk PDF export
- **PHPSpreadsheet** untuk Excel export

## Fitur Keamanan

- Password hashing dengan `password_hash()` dan `password_verify()`
- SQL injection prevention dengan prepared statements
- Session hijacking protection
- XSS prevention dengan `htmlspecialchars()`
- CSRF protection untuk form submissions
- Role-based access control

## Troubleshooting

### Error "Class not found"
Pastikan Anda sudah menjalankan `composer install` untuk menginstall dependencies.

### Error koneksi database
- Cek konfigurasi di `config/database.php`
- Pastikan MySQL service berjalan
- Cek nama database dan credentials

### Reminder tidak berfungsi
- Cek browser console untuk error JavaScript
- Pastikan file audio tersedia di `assets/audio/`
- Cek AJAX endpoint di `api/reminders.php`

### Export PDF/Excel error
- Pastikan libraries TCPDF dan PHPSpreadsheet terinstall
- Cek permission folder `vendor/`
- Cek memory limit di PHP configuration

## Pengembangan Selanjutnya

- [ ] Integrasi dengan API WhatsApp Business
- [ ] Mobile app dengan Flutter/React Native
- [ ] Email notification system
- [ ] Multi-language support
- [ ] Advanced analytics dashboard
- [ ] Cloud deployment ready

## Kontribusi

1. Fork project ini
2. Buat branch fitur Anda (`git checkout -b fitur-baru`)
3. Commit perubahan Anda (`git commit -am 'Menambahkan fitur baru'`)
4. Push ke branch (`git push origin fitur-baru`)
5. Buat Pull Request

## Lisensi

Project ini open source dan tersedia untuk penggunaan pribadi dan komersial.

## Support

Untuk pertanyaan dan support, silakan buat issue di repository ini.

---

**Dikembangkan dengan ❤️ untuk memudahkan pelayanan SAMSAT STNK**