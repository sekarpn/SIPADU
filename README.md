# SIPADU

**SIPADU (Sistem Informasi Peminjaman Auditorium)** merupakan aplikasi berbasis web untuk membantu proses pengajuan, pengelolaan, dan pemantauan peminjaman auditorium di lingkungan Universitas Pembangunan Nasional "Veteran" Jakarta (UPNVJ).

Aplikasi ini dikembangkan menggunakan **Laravel 12**, **PHP 8.2+**, **Blade**, dan **MySQL**. SIPADU memiliki tiga role pengguna, yaitu Admin, Mahasiswa, dan Pegawai.

## Daftar Isi

- [Fitur Aplikasi](#fitur-aplikasi)
- [Teknologi](#teknologi)
- [Persyaratan Sistem](#persyaratan-sistem)
- [Instalasi dan Konfigurasi](#instalasi-dan-konfigurasi)
- [Menjalankan Aplikasi](#menjalankan-aplikasi)
- [Akun Awal](#akun-awal)
- [Role dan Hak Akses](#role-dan-hak-akses)
- [Struktur Project](#struktur-project)
- [Catatan Penggunaan](#catatan-penggunaan)

## Fitur Aplikasi

### 1. Halaman Publik

- Landing page yang menampilkan informasi SIPADU.
- Slideshow dan informasi auditorium.
- Informasi alur pengajuan peminjaman.
- SOP dan FAQ peminjaman auditorium.
- Informasi kontak dan layanan.
- Chatbot untuk membantu pengguna memperoleh informasi dan memeriksa ketersediaan auditorium.

### 2. Autentikasi dan Pengelolaan Akun

- Registrasi akun menggunakan email institusi UPNVJ.
- Login dan logout.
- Pengalihan halaman setelah login berdasarkan role pengguna.
- Pengelolaan profil dan perubahan password.
- Pengaturan notifikasi sistem.
- Pengelolaan data pengguna oleh Admin.

### 3. Fitur Mahasiswa dan Pegawai

- Dashboard dengan ringkasan informasi peminjaman.
- Melihat daftar dan detail auditorium, termasuk informasi kapasitas, lokasi, fasilitas, serta status auditorium.
- Mengajukan peminjaman auditorium.
- Menyimpan pengajuan sebagai draft dan melanjutkannya kembali.
- Mengubah pengajuan apabila status dan ketentuannya masih memungkinkan.
- Mengunggah dokumen surat peminjaman dan proposal kegiatan dalam format PDF.
- Melihat status dan riwayat pengajuan.
- Membatalkan pengajuan sesuai ketentuan status.
- Melihat jadwal peminjaman yang telah disetujui.
- Mengakses panduan, SOP, dan FAQ.
- Mengelola profil, password, serta preferensi notifikasi.

### 4. Fitur Admin

- Dashboard Admin.
- Melihat dan mengelola pengajuan peminjaman.
- Memberikan keputusan pengajuan, termasuk Disetujui, Ditolak, atau Perlu Revisi.
- Menambahkan catatan pada keputusan pengajuan.
- Melihat dan mengunduh dokumen surat peminjaman serta proposal kegiatan.
- Melihat laporan peminjaman dengan filter data.
- Mengekspor data pengajuan dan laporan ke format CSV.
- Mengunduh laporan dalam format PDF.
- Mengelola data auditorium, termasuk informasi dan status aktif/nonaktif.
- Mengelola data pengguna.
- Mengelola konten informasi yang ditampilkan pada halaman publik dan halaman panduan, seperti alur pengajuan, SOP, FAQ, serta informasi kontak dan layanan.

### 5. Notifikasi

- Notifikasi aktivitas dan perubahan status pengajuan.
- Notifikasi pengajuan baru untuk Admin.
- Notifikasi terkait perubahan data akun dan informasi auditorium.
- Pengaturan notifikasi sistem melalui halaman profil.
- Status notifikasi yang telah dibaca atau dihapus disimpan berdasarkan pengguna.

### 6. Chatbot

Chatbot SIPADU menyediakan bantuan informasi seputar penggunaan aplikasi dan peminjaman auditorium, antara lain:

- Menampilkan informasi alur pengajuan, SOP, dan FAQ.
- Memberikan informasi auditorium.
- Membantu merekomendasikan auditorium berdasarkan jumlah peserta.
- Memeriksa ketersediaan auditorium berdasarkan tanggal.
- Menyediakan pilihan tanggal pemeriksaan dengan ketentuan pengajuan minimal H-7.
- Menggunakan Gemini API apabila API key dikonfigurasi. Jika tidak tersedia, chatbot tetap memiliki mekanisme respons berbasis aturan lokal.

## Teknologi

| Bagian                | Teknologi                                     |
| --------------------- | --------------------------------------------- |
| Backend               | PHP 8.2+ dan Laravel 12                       |
| Frontend              | Blade, HTML, CSS, dan JavaScript              |
| Database              | MySQL atau MariaDB                            |
| PDF                   | Laravel DomPDF (`barryvdh/laravel-dompdf`)    |
| Chatbot AI (opsional) | Google Gemini API                             |
| Dependency PHP        | Composer                                      |
| Asset frontend        | CSS dan JavaScript yang tersedia pada project |

## Persyaratan Sistem

Pastikan perangkat telah memiliki:

- PHP **8.2 atau lebih baru**.
- Composer 2.
- MySQL 8 atau MariaDB.
- Node.js dan npm.
- Web browser modern.

Ekstensi PHP yang diperlukan oleh aplikasi Laravel dan koneksi database meliputi:

- `ctype`
- `fileinfo`
- `mbstring`
- `openssl`
- `pdo`
- `pdo_mysql`
- `tokenizer`
- `xml`

Pastikan ekstensi tersebut aktif pada konfigurasi PHP yang digunakan.

## Instalasi dan Konfigurasi

### 1. Siapkan Project

Unduh atau ekstrak repository SIPADU, kemudian buka folder project melalui VS Code atau terminal.

```bash
cd SIPADU-main
```

### 2. Install Dependency

Jalankan perintah berikut untuk memasang dependency PHP:

```bash
composer install
```

### 3. Siapkan File Environment

Salin file `.env.example` menjadi `.env`.

Pada Windows Command Prompt:

```bat
copy .env.example .env
```

Pada macOS/Linux atau Git Bash:

```bash
cp .env.example .env
```

Buka `.env`, lalu sesuaikan konfigurasi database dengan MySQL lokal. Contoh konfigurasi yang digunakan project:

```env
APP_NAME="SIPADU"
APP_ENV=local
APP_KEY=
APP_DEBUG=true
APP_TIMEZONE=Asia/Jakarta
APP_URL=http://localhost:8000

LOG_CHANNEL=stack
LOG_LEVEL=debug

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=
DB_USERNAME=
DB_PASSWORD=

SESSION_DRIVER=database
SESSION_LIFETIME=120
QUEUE_CONNECTION=database
CACHE_STORE=database

MAIL_MAILER=log
MAIL_FROM_ADDRESS="sipadu@upnvj.ac.id"
MAIL_FROM_NAME="${APP_NAME}"
```

Setelah membuat file `.env`, generate application key:

```bash
php artisan key:generate
```

**Catatan konfigurasi:**

- `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` harus disesuaikan dengan konfigurasi MySQL masing-masing.
- Project menggunakan penyimpanan session dan cache melalui database, serta koneksi queue database. Migration bawaan project menyiapkan tabel yang diperlukan.
- `MAIL_MAILER=log` mengarahkan keluaran mail ke log aplikasi, bukan mengirim email melalui SMTP. Notifikasi yang digunakan aplikasi ditampilkan di dalam sistem.
- `APP_DEBUG=true` hanya untuk pengembangan lokal. Ubah menjadi `false` saat deployment.

### 4. Buat Database MySQL

Buat database kosong di MySQL. Nama database harus sama dengan nilai `DB_DATABASE` pada `.env`.

Contoh:

```sql
CREATE DATABASE sipadu_upnvj;
```

### 5. Jalankan Migration dan Seeder

Jalankan perintah:

```bash
php artisan migrate --seed
```

Migration akan membuat tabel yang dibutuhkan aplikasi. Seeder akan mengisi data awal, termasuk akun Admin, data auditorium, dan konten informasi SIPADU.

> **Perhatian:**

- Seeder project juga membuat akun admin awal. Untuk keamanan, periksa mekanisme akun awal tersebut dan segera ganti kredensialnya sebelum aplikasi digunakan bersama atau dipublikasikan ke lingkungan produksi. Jangan mencantumkan password akun awal di README atau repository publik.
- Jika ingin menghapus seluruh tabel dan mengisi ulang database dari awal, gunakan `php artisan migrate:fresh --seed`. Perintah tersebut menghapus seluruh data yang sudah tersimpan di database, jadi gunakan hanya jika memang ingin melakukan reset.

### 6. Install Dependency Frontend

```bash
npm install
```

Build aset frontend:

```bash
npm run build
```

Selama pengembangan, aset juga dapat dijalankan melalui Vite:

```bash
npm run dev
```

### 7. Buat Symbolic Link Storage

Jalankan perintah berikut agar file yang disimpan pada storage publik dapat diakses oleh aplikasi:

```bash
php artisan storage:link
```

### 8. Bersihkan Cache Konfigurasi (Jika Diperlukan)

Setelah mengubah file `.env`, jalankan:

```bash
php artisan config:clear
php artisan cache:clear
```

## Menjalankan Aplikasi

Jalankan server Laravel:

```bash
php artisan serve
```

Buka aplikasi melalui browser:

```text
http://127.0.0.1:8000
```

Untuk menjalankan aplikasi secara lokal, proses build frontend Vite tidak menjadi langkah wajib pada konfigurasi tampilan project ini karena stylesheet utama tersedia di direktori `public/css`.

## Akun Awal

Akun Admin dibuat melalui `DatabaseSeeder`.

| Keterangan | Akun                |
| ---------- | ------------------- |
| Email      | `admin@upnvj.ac.id` |
| Password   | `admin123`          |
| Role       | Admin               |

Segera ganti password awal setelah berhasil login. Jangan menggunakan kredensial bawaan untuk lingkungan produksi.

Mahasiswa dan Pegawai dapat membuat akun melalui halaman **Daftar** dengan menggunakan domain email institusi yang sesuai. Role akan ditentukan otomatis oleh sistem berdasarkan domain email.

## Role dan Hak Akses

| Role      | Hak akses utama                                                                                           |
| --------- | --------------------------------------------------------------------------------------------------------- |
| Admin     | Mengelola pengajuan, keputusan peminjaman, laporan, auditorium, pengguna, dan konten informasi.           |
| Mahasiswa | Melihat informasi auditorium, mengajukan dan memantau peminjaman, mengelola draft, serta mengatur profil. |
| Pegawai   | Mengakses fitur peminjaman dan pengelolaan akun sesuai hak akses Pegawai.                                 |

## Struktur Project

## Struktur Direktori

```text
SIPADU-main/
├── app/
│   ├── Http/
│   │   ├── Controllers/    # Pengendali alur aplikasi
│   │   └── Middleware/     # Pemeriksaan autentikasi dan hak akses
│   ├── Models/             # Model dan relasi database
│   ├── Notifications/      # Komponen notifikasi aplikasi
│   └── Services/           # Layanan pendukung
├── bootstrap/              # Bootstrap aplikasi Laravel
├── config/                 # Konfigurasi aplikasi
├── database/
│   ├── migrations/         # Struktur dan perubahan tabel database
│   └── seeders/            # Data awal aplikasi
├── public/                 # Aset publik dan hasil build frontend
├── resources/
│   └── views/              # Template halaman Blade
├── routes/                 # Definisi route aplikasi
├── storage/                # File, cache, dan log aplikasi
├── tests/                  # Pengujian aplikasi
├── .env.example            # Contoh konfigurasi environment
├── composer.json           # Dependency PHP
├── package.json            # Dependency dan script frontend
└── vite.config.js          # Konfigurasi Vite
```

## Catatan Penggunaan

- Pengajuan peminjaman memiliki ketentuan tanggal minimal **H-7** sebelum tanggal kegiatan.
- Pilihan sesi peminjaman yang dikonfigurasi pada aplikasi adalah Sesi Pagi (07.00–11.00), Sesi Siang (13.00–17.00), dan Full Day (07.00–17.00).
- Sistem memeriksa bentrok jadwal berdasarkan data peminjaman yang sudah tersimpan dan status pengajuannya.
- Chatbot dapat digunakan tanpa Gemini API key dengan kemampuan respons berbasis aturan lokal. Untuk mengaktifkan respons Gemini, isi `GEMINI_API_KEY` pada `.env`.
- Pengiriman email belum menjadi konfigurasi default project. Nilai bawaan `MAIL_MAILER=log` menyimpan keluaran email ke log aplikasi, bukan mengirimkannya ke alamat email pengguna.
- Data awal auditorium dan konten informasi bersumber dari `DatabaseSeeder`. Periksa kembali informasi operasional dengan pihak pengelola sebelum aplikasi digunakan secara resmi.
- Untuk penggunaan di lingkungan produksi, sesuaikan `APP_ENV`, `APP_DEBUG`, `APP_URL`, kredensial database, konfigurasi penyimpanan, serta keamanan server. Jangan menggunakan `APP_DEBUG=true` atau password bawaan pada server publik.

## Catatan Keamanan dan Deployment

Sebelum aplikasi dipasang pada server:

1. Atur `APP_ENV=production` dan `APP_DEBUG=false`.
2. Gunakan `APP_KEY` yang dibuat khusus untuk environment deployment.
3. Gunakan database dan akun database khusus aplikasi dengan hak akses secukupnya.
4. Ganti kredensial akun admin awal dan jangan gunakan password bawaan.
5. Simpan API key dan informasi rahasia hanya melalui environment server.
6. Jangan mengunggah file `.env`, backup database, atau dokumen pengguna ke repository publik.
7. Aktifkan HTTPS dan atur permission direktori `storage` serta `bootstrap/cache`.
8. Siapkan backup database secara berkala.
9. Jalankan build aset frontend untuk versi produksi.

Setelah mengubah konfigurasi pada server, cache Laravel dapat dibersihkan dengan:

```bash
php artisan optimize:clear
```

## Pengujian

Jalankan pengujian otomatis yang tersedia dengan:

```bash
php artisan test
```

---

## SIPADU Capstone

SIPADU dikembangkan sebagai proyek aplikasi untuk mendukung proses peminjaman auditorium UPNVJ agar pengajuan dan pengelolaannya dapat dilakukan secara lebih terstruktur.
