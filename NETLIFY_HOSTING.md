# Panduan Hosting Klinik Anak Happy (Netlify + Backend PHP + Supabase)

Netlify merupakan layanan hosting statis/JAMstack dan **tidak menjalankan runtime PHP/MySQL secara langsung**. Karena project ini dibangun dengan **PHP + PDO + Session** (`index.php`, `antrian.php`, `admin.php`, `api/*.php`), gunakan arsitektur gratis berikut agar domain utama berjalan di Netlify tanpa mengubah sistem backend yang sudah ada:

```
Browser Pengguna
   │
   ▼
Netlify (Custom Domain & CDN via netlify.toml)
   ├── /assets/*  ──▶ Dilayani langsung dari CDN Netlify
   └── /, /*.php, /api/*  ──▶ Proxy (200) ke Backend PHP (Docker)
                                      │
                                      ▼
                               Supabase PostgreSQL
```

---

## Langkah 1: Siapkan Database Gratis di Supabase
1. Buat project baru di [Supabase](https://supabase.com).
2. Buka **SQL Editor**, salin seluruh isi file `supabase_schema.sql`, lalu klik **Run**.
3. Masuk ke **Project Settings -> Database -> Connection String (URI)** dan salin URI PostgreSQL (`DATABASE_URL`).

## Langkah 2: Deploy Backend PHP Menggunakan `Dockerfile`
File `Dockerfile` di root project sudah menginstal `php:8.2-apache`, `pdo_mysql`, dan `pdo_pgsql` (untuk Supabase).
1. Push repository ini ke GitHub.
2. Buat **Web Service** baru di **Render**, **Koyeb**, atau **Railway** menggunakan runtime **Docker** (otomatis membaca `Dockerfile`).
3. Tambahkan Environment Variable berikut pada platform tersebut:
   - `DATABASE_URL` = *(URI PostgreSQL dari Supabase)*
4. Catat URL publik backend PHP Anda (contoh: `https://klinik-anak-api.onrender.com`).

## Langkah 3: Hubungkan & Deploy ke Netlify
1. Buka file `netlify.toml`.
2. Hapus tanda komentar (`#`) pada bagian `[[redirects]]` dan ganti `https://YOUR-PHP-BACKEND.onrender.com` dengan URL backend PHP Anda dari Langkah 2.
3. Hubungkan repository GitHub Anda ke [Netlify](https://app.netlify.com) (`Add new site -> Import an existing project`).
   - **Build command:** *(biarkan mengikuti `netlify.toml`)*
   - **Publish directory:** `.`
4. Klik **Deploy site**.

---

## Akun Bawaan per Peran (Isolasi Ketat)
Setelah aktif, setiap pengguna hanya bisa membuka modul sesuai perannya:
- **Admin** (`admin` / kode `040207`): *Laporan Keuangan, Pembagian Hasil Dokter & RS, Verifikasi Dokter*
- **Dokter** (`dokter` / sandi `password123` atau kode unik `DOK-...` hasil verifikasi Admin): *Modul Dokter (Rekam Medis, Gigi, Vaksin) & Rekap Bagi Hasil Pribadi*
- **Asisten Dokter** (`asisten1` atau `asisten2` / sandi `password123`): *Input Tanda Vital, Log Suhu/Berat/Tensi, & Stok Obat/Vaksin*
- **Resepsionis & Kasir** (`resepsionis` / sandi `password123`): *Pendaftaran Pasien, Antrean, Pembayaran Kasir & Cetak Nota*
