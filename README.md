# SinerGo — Sistem Absensi Karyawan Bank Mandiri Taspen (Flutter + PHP/MySQL)

Aplikasi presensi pegawai dan monitoring Kepala Cabang untuk **PT Bank Mandiri Taspen KCP Cibinong**, dibangun dengan **Flutter** (Android, Web, Windows) dan terhubung ke database **MySQL / phpMyAdmin** melalui REST API PHP di folder `backend/`.

## Struktur Proyek

```text
tugas-prak2/
├── assets/icons/           # Logo resmi Danantara Indonesia & Bank Mandiri Taspen
├── backend/                # REST API PHP & konfigurasi MySQL Laragon
│   ├── api.php             # Endpoint status, fetch_all, save_attendance, sync_all, approval, dll.
│   ├── db.php              # Koneksi PDO MySQL (default DB: db_absensi_tugas2)
│   ├── database.sql        # Skema tabel database MySQL
│   └── .env.example        # Template konfigurasi OTP/Mailer (salin menjadi .env secara lokal)
├── lib/
│   ├── core/               # Tema, konstanta, PBKDF2-SHA256 hasher (210k iterasi), utilitas WIB & GPS
│   ├── data/               # Model JSON, layanan API/GPS/Kamera/PDF, dan Repository
│   └── ui/                 # Tampilan Login, Portal Karyawan, & Portal Kepala Cabang/Admin (MVVM)
└── test/                   # Unit test & widget test Flutter
```

## Cara Menjalankan

1. **Siapkan Database di Laragon / phpMyAdmin**:
   - Jalankan **Apache** dan **MySQL** (**Start All** di Laragon).
   - Impor `backend/database.sql` melalui phpMyAdmin (database `db_absensi_tugas2`), atau jalankan `backend/api.php` agar database terbentuk otomatis.
   - Jika memakai OTP Email/WhatsApp, salin `backend/.env.example` menjadi `backend/.env` dan isi kredensial Anda.

2. **Jalankan Aplikasi Flutter**:
   ```bash
   flutter pub get
   flutter analyze
   flutter test
   flutter run -d chrome   # atau -d windows / -d android
   ```
