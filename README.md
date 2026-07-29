# POS Kasir — Sistem Manajemen Penjualan & Inventaris

**Dsolve Studio · Prigel Unnestech Batch 7**  
Aplikasi Point of Sale (PoS) *Full-Stack* (Laravel + React) yang dirancang cepat dan andal untuk operasional toko/outlet skala kecil hingga menengah. Sistem ini mencatat penjualan secara akurat, mengelola inventaris, mendukung akuntabilitas shift, dan menyediakan pelaporan yang mendetail bagi pemilik usaha.

---

## 🛠 Teknologi

| Bagian | Teknologi |
|---|---|
| **Backend** | PHP 8.2+, Laravel 11.x, SQLite, Laravel Sanctum |
| **Frontend** | React 18, React Router DOM, Vite 8, Tailwind CSS |
| **Database** | SQLite (`database/database.sqlite`) |

---

## ✨ Fitur Utama (Berdasarkan PRD)

- **Manajemen Pengguna & Role (RBAC):** Akses Admin, Kasir, Supervisor, dan Operator Inventaris dengan izin spesifik (dilengkapi fitur anonimisasi data pengguna).
- **Katalog & Inventaris:** Manajemen produk, kategori, pelacakan pergerakan stok, dan sinkronisasi stok antar outlet.
- **Transaksi Kasir (Checkout):** Keranjang belanja yang responsif, pencarian produk cepat, diskon, pajak, hold/resume transaksi, dan pembayaran multi-metode.
- **Manajemen Shift:** Buka dan tutup shift kasir, rekonsiliasi kas (*Expected* vs *Actual*), dan pencatatan selisih.
- **Pelaporan & Audit Log:** Laporan penjualan harian yang bisa diekspor ke CSV, riwayat pergerakan stok, dan jejak audit (*Audit Trail*) untuk aktivitas sensitif.
- **Code-Splitting & Responsivitas Mobile:** Akses awal jauh lebih cepat berkat *lazy loading* komponen, serta UI yang dioptimalkan dengan baik untuk perangkat *mobile* dan *desktop*.

---

## 🚀 Setup Lokal

```bash
# 1. Clone repo
git clone <repo-url>
cd pos-api

# 2. Install dependencies (Backend & Frontend)
composer install
npm install

# 3. Konfigurasi Environment
cp .env.example .env
php artisan key:generate

# 4. Siapkan Database SQLite
touch database/database.sqlite
php artisan migrate:fresh --seed

# 5. Jalankan Aplikasi
# Buka dua terminal untuk menjalankan backend dan frontend secara bersamaan:

# Terminal 1 (Backend API)
php artisan serve

# Terminal 2 (Frontend Vite)
npm run dev
```

> 🌐 **Aplikasi Web** dapat diakses di: `http://localhost:5173` (atau sesuai port Vite)  
> 🔌 **Dokumentasi API (Swagger)** tersedia di: `http://localhost:8000/api/documentation`

---

## 🔑 Akun Default (Seeder)

| Role | Username | Password |
|---|---|---|
| **Admin** | `admin` | `password` |
| **Kasir** | `kasir` | `password` |
| **Supervisor** | `supervisor` | `password` |
| **Operator Inv.** | `operator` | `password` |

---

## 💾 Backup & Restore Database (COMNFR-07)

Project menggunakan SQLite, sehingga backup dilakukan dengan menyalin file database dengan cepat.

```bash
# Membuat Backup (Tersimpan otomatis di storage/backups)
php artisan db:backup

# Restore dari Backup
php artisan db:restore

# Verifikasi Integritas Data setelah Restore
php artisan db:verify
```

---

## 🚧 Status & Keterbatasan (Known Limitations)

Sesuai dengan kesepakatan spesifikasi MVP Magang, berikut adalah hal-hal yang belum selesai sepenuhnya:
1. **Notifikasi (COMFR-05):** Endpoint/abstrak untuk pengiriman notifikasi otomatis (email/push/messaging) kepada pengguna atau admin belum tersedia.
2. **Payment Gateway:** Integrasi langsung (*production*) dengan bank/payment processor/QRIS pihak ketiga belum diimplementasikan (sistem saat ini hanya mencatat penerimaan metode pembayaran tunai/manual).

*(Catatan: Fitur Diskon per item, Refund dengan batas waktu 30 hari untuk Supervisor, Stock Opname, dan Background Sync Transaksi Offline sudah **SELESAI** dan diimplementasikan sesuai PRD).*

---

## 👥 Tim Pengembang

| Nama | Peran |
|---|---|
| **Mufid Athooyaa** | Frontend Web Developer |
| **Muhamad Firdaus** | UI/UX Designer |
| **Reihan Diaz Pramudya** | Backend Developer |
| **Tegar Desduido Hasbing Mulia**| Backend Developer |

**Mentor:** Dsolve Studio — Prigel Unnestech Batch 7
