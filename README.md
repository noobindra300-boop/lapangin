# Lapangin — Sistem Booking Fasilitas Olahraga

Aplikasi web untuk booking lapangan/fasilitas olahraga, booking pelatih, dan
keanggotaan (membership), dibangun dengan PHP native (PDO) + PostgreSQL.

## 🌐 Akses Online

- **URL Aplikasi:** _(isi setelah deploy, contoh: https://lapangin-produksi.up.railway.app)_
- **Status:** Online (deploy via Railway)

## 🔑 Akun Demo

| Email              | Password  |
|--------------------|-----------|
| demo@lapangin.com  | demo1234  |

> Akun ini dibuat lewat `setup_demo.php` (lihat bagian instalasi di bawah).

---

## 🛠️ Instalasi Lokal (Development)

1. Pastikan PHP >= 8.1 dan PostgreSQL sudah terpasang di komputer.
2. Buat database baru: `db_booking_fasilitas`
3. Import skema database:
   ```bash
   psql -U postgres -d db_booking_fasilitas -f booking_fasilitas_olahraga.sql
   ```
4. Copy `.env.example` jadi `.env`, isi password Postgres lokal kamu (file `.env`
   ini hanya dipakai kalau kamu pakai tools seperti `symfony/dotenv` — kalau
   tidak, cukup set environment variable manual atau edit sementara di
   `koneksi.php` bagian fallback lokal).
5. Jalankan server bawaan PHP:
   ```bash
   php -S localhost:8000
   ```
6. Buka `http://localhost:8000`

---

## ☁️ Deployment Online (Railway + GitHub)

Ikuti urutan ini persis:

### 1. Push project ke GitHub
```bash
git init
git add .
git commit -m "Initial commit - Lapangin booking system"
git branch -M main
git remote add origin https://github.com/USERNAME/lapangin.git
git push -u origin main
```
> Ganti `USERNAME` dan nama repo sesuai punya kamu. Repo boleh public,
> karena tidak ada kredensial yang ikut ter-commit (lihat `koneksi.php` —
> semua kredensial dibaca dari environment variable Railway).

### 2. Buat Project di Railway
1. Buka [railway.app](https://railway.app) → login pakai akun GitHub.
2. Klik **New Project** → **Deploy from GitHub repo** → pilih repo `lapangin`.
3. Railway otomatis mendeteksi ini project PHP (lewat `composer.json`) dan
   mulai build.

### 3. Tambah Database PostgreSQL
1. Di dalam project Railway yang sama, klik **+ New** → **Database** →
   **Add PostgreSQL**.
2. Railway otomatis membuat service Postgres dan meng-inject variabel
   `DATABASE_URL` ke service PHP kamu **kalau** kamu hubungkan (Railway
   biasanya melakukannya otomatis via "Variable Reference"; kalau belum,
   buka service PHP → tab **Variables** → **Add Reference** → pilih
   `DATABASE_URL` dari service Postgres).

### 4. Import skema database ke Postgres Railway
1. Klik service **Postgres** di Railway → tab **Data** (atau **Query**).
2. Buka **Connect** untuk melihat kredensial (host, port, user, password, db),
   atau langsung gunakan tombol **Query** yang tersedia di dashboard Railway.
3. Cara termudah: dari komputer kamu, jalankan (isi sesuai kredensial yang
   Railway tampilkan di tab **Connect**):
   ```bash
   psql "postgresql://USER:PASSWORD@HOST:PORT/DBNAME" -f booking_fasilitas_olahraga.sql
   ```
4. Pastikan tidak ada error — cek tabel sudah muncul di tab **Data**.

### 5. Generate Domain Publik
1. Di service PHP kamu → tab **Settings** → bagian **Networking** →
   klik **Generate Domain**.
2. Railway akan kasih URL publik, contoh: `https://lapangin-production.up.railway.app`
3. Catat URL ini untuk laporan/presentasi.

### 6. Buat Akun Demo
1. Buka `https://url-kamu.up.railway.app/setup_demo.php`
2. Halaman akan menampilkan email & password demo yang siap dipakai
   (`demo@lapangin.com` / `demo1234`).
3. **Setelah berhasil, hapus file `setup_demo.php`** dari repo (commit &
   push lagi), supaya tidak bisa diakses/disalahgunakan orang lain:
   ```bash
   git rm setup_demo.php
   git commit -m "Remove one-time demo setup script"
   git push
   ```
4. Login ke aplikasi pakai kredensial demo di atas untuk memastikan semua
   berjalan lancar.

### 7. Cek ulang checklist WAJIB
- [ ] URL aplikasi publik bisa diakses (test di browser lain/incognito)
- [ ] URL tetap aktif minimal 2 minggu dari tanggal submit
- [ ] Akun demo tersedia dan bisa login
- [ ] Tidak ada password/API key hardcode di kode yang di-push (cek lagi
      `koneksi.php` — sudah aman karena pakai `getenv()`)
- [ ] README ini sudah mencantumkan cara akses online + kredensial demo

---

## 📁 Struktur Halaman

| File | Fungsi |
|---|---|
| `beranda.php` | Landing page |
| `login.php` / `daftar.php` | Autentikasi |
| `daftar_fasilitas.php` | Daftar fasilitas olahraga |
| `booking.php` / `rincian.php` / `checkout.php` | Alur booking fasilitas |
| `booking_pelatih.php` | Booking pelatih |
| `booking_saya.php` | Riwayat booking user |
| `keanggotaan.php` / `upgrade.php` | Membership |
| `profil.php` | Profil user |
| `dashboard_admin.php` | Panel admin |
| `koneksi.php` | Koneksi database & helper functions |
| `setup_demo.php` | Script sekali-pakai pembuat akun demo (hapus setelah dipakai) |

## 🧰 Tech Stack

- PHP native (PDO)
- PostgreSQL
- Tailwind CSS (CDN)
- Hosting: Railway
