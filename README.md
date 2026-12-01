# PitLine — Booking Servis Motor Batam

Aplikasi web booking jadwal servis motor di Batam berbasis **Laravel 13** dan **MySQL**, dengan tampilan bersih, terang, dan minim warna.

## Fitur Utama

- **Pengguna:**
  - Katalog 12 bengkel mitra di Batam dengan pencarian dan filter area.
  - Pemilihan layanan, jadwal 7 hari bebas bentrok slot, catatan keluhan, edit jadwal, pembatalan, dan *pesan lagi*.
  - Pembayaran **Cash**, **QRIS**, atau **Debit** serta E-Tiket barcode Code-39 siap cetak.
  - Autentikasi email/password dan dukungan Google OAuth.
- **Admin (`/admin`):**
  - Dashboard KPI, grafik booking 7 hari terakhir, dan bengkel terlaris.
  - Kelola booking (filter & ubah status/pembayaran), kelola bengkel mitra, kelola pengguna, serta notifikasi pesanan baru.
  - Dialog konfirmasi sebelum aksi **Hapus** maupun **Keluar**.

## Struktur Database

Repository ini menyertakan dua opsi setup database:

1. **Import langsung file SQL dump:** `database/pitline.sql`
2. **Migrasi & Seeder Laravel:** `database/migrations/` dan `database/seeders/DatabaseSeeder.php`

## Cara Menjalankan di Lokal

```bash
composer install
cp .env.example .env
php artisan key:generate
```

Buat database MySQL bernama `pitline`, lalu pilih salah satu cara berikut:

**Opsi A — Import SQL dump:**
```bash
mysql -u root < database/pitline.sql
```

**Opsi B — Migrasi & Seeder:**
```bash
php artisan migrate --seed
```

Jalankan server lokal:
```bash
php artisan serve --port=8001
```

Buka `http://localhost:8001` di browser.

## Menjalankan Tes

```bash
php artisan test
```
