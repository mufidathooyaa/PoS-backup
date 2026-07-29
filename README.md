# POS-API — Sistem Kasir Backend

**Dsolve Studio · Prigel Unnestech Batch 7**  
Backend REST API untuk sistem Point of Sale (PoS) berbasis Laravel + SQLite.

---

## Teknologi

| Stack | Versi |
|---|---|
| PHP | >= 8.2 |
| Laravel | 11.x |
| Database | SQLite (file `database/database.sqlite`) |
| Auth | Laravel Sanctum (token-based) |

---

## Setup Lokal

```bash
# 1. Clone repo
git clone <repo-url>
cd pos-api

# 2. Install dependencies
composer install
npm install

# 3. Salin file environment
cp .env.example .env

# 4. Generate app key
php artisan key:generate

# 5. Buat file SQLite (jika belum ada)
touch database/database.sqlite

# 6. Jalankan migrasi + seeder
php artisan migrate:fresh --seed

# 7. Jalankan server
php artisan serve
```

> API tersedia di: `http://localhost:8000/api`

---

## Environment Variables Penting

| Variable | Keterangan | Contoh |
|---|---|---|
| `APP_KEY` | Kunci enkripsi Laravel (wajib) | Di-generate otomatis |
| `APP_URL` | URL aplikasi | `http://localhost:8000` |
| `DB_CONNECTION` | Driver database | `sqlite` |
| `CACHE_STORE` | Driver cache (untuk idempotency & price override) | `database` |
| `MAIL_MAILER` | Driver email (gunakan `log` untuk dev) | `log` |

---

## Akun Default (setelah seeder)

| Role | Username | Password |
|---|---|---|
| Admin | `admin` | `password` |
| Kasir | `kasir` | `password` |

---

## Endpoint API Utama

| Method | Endpoint | Keterangan |
|---|---|---|
| `POST` | `/api/login` | Login user |
| `POST` | `/api/register` | Daftar toko + Admin baru |
| `POST` | `/api/logout` | Logout |
| `GET` | `/api/me` | Info user aktif |
| `POST` | `/api/me/change-password` | Ganti password sendiri |
| `POST` | `/api/shifts/open` | Buka shift |
| `POST` | `/api/shifts/{id}/close` | Tutup shift |
| `GET` | `/api/catalog` | Daftar produk (untuk kasir) |
| `POST` | `/api/transactions` | Buat transaksi baru |
| `POST` | `/api/transactions/hold` | Tahan keranjang |
| `POST` | `/api/transactions/{id}/resume` | Lanjutkan keranjang |
| `POST` | `/api/transactions/{id}/void` | Batalkan transaksi |
| `POST` | `/api/transactions/{id}/refund` | Refund transaksi |
| `GET` | `/api/reports/daily` | Laporan harian |
| `GET` | `/api/reports/daily/export` | Export CSV laporan |
| `GET` | `/api/audit-logs` | Riwayat audit |
| `GET` | `/api/health` | Health check |
| `GET` | `/api/observability/summary` | Ringkasan latensi & error |
| `POST` | `/api/users/{id}/anonymize` | Anonimkan data user (COMNFR-02) |

Dokumentasi API lengkap tersedia via Swagger: `/api/documentation`

---

## Backup & Restore (COMNFR-07)

Project menggunakan SQLite — backup dilakukan dengan menyalin file database.

### Membuat Backup

```bash
php artisan db:backup
```

File backup disimpan di `storage/backups/backup-YYYY-MM-DD-HHmmss.sqlite`.  
Secara default, **7 backup terbaru** disimpan; backup lama otomatis dihapus.

Untuk menyimpan lebih banyak:
```bash
php artisan db:backup --keep=14
```

### Restore dari Backup

```bash
# Pilih interaktif dari daftar backup tersedia
php artisan db:restore

# Atau langsung tunjuk file-nya
php artisan db:restore --file=backup-2026-07-28-120000.sqlite
```

> ⚠️ Sebelum menimpa database aktif, command ini otomatis membuat **safety backup** (`pre-restore-*.sqlite`).

### Verifikasi Setelah Restore

```bash
php artisan db:verify
```

Output menampilkan jumlah record per tabel inti (outlets, users, transactions, shifts, dll).  
Pastikan semua baris menunjukkan status **✅ OK**.

### Jadwal Backup yang Disarankan

| Lingkungan | Frekuensi | Cara |
|---|---|---|
| Development | Manual sebelum demo / sebelum `migrate:fresh` | `php artisan db:backup` |
| Staging | Harian (malam hari) | Task Scheduler / cron |
| Pilot / Demo | Sebelum & sesudah sesi demo | `php artisan db:backup` |

Untuk backup otomatis harian di Linux/Mac, tambahkan ke crontab:
```bash
0 2 * * * cd /path/to/pos-api && php artisan db:backup >> /dev/null 2>&1
```

---

## Known Limitations

| # | Keterbatasan | Catatan |
|---|---|---|
| 1 | **Offline Queue** (POSFR-14) | Field `sync_status` sudah ada tapi antrian offline belum fungsional |
| 2 | **Time window refund** (POSFR-09) | Belum ada batas waktu maksimum untuk refund |
| 3 | **Notifikasi** (COMFR-05) | Belum diimplementasikan (email/push/messaging) |
| 4 | **Diskon per item** (POSFR-04) | Diskon hanya di level transaksi, bukan per item |
| 5 | **TLS** (COMNFR-01) | Diserahkan ke konfigurasi deployment |

---

## Struktur Folder Penting

```
app/
├── Console/Commands/
│   ├── BackupDatabase.php   ← php artisan db:backup
│   ├── RestoreDatabase.php  ← php artisan db:restore
│   └── VerifyDatabase.php   ← php artisan db:verify
├── Http/Controllers/Api/    ← semua endpoint API
├── Models/                  ← Eloquent models
└── Services/
    ├── AuditLogger.php      ← pencatat audit trail
    └── OutletContext.php    ← resolver outlet aktif

database/
├── migrations/              ← skema tabel
├── seeders/                 ← data awal (roles, admin, produk contoh)
└── database.sqlite          ← file database (jangan di-commit ke git!)

storage/
└── backups/                 ← hasil backup db:backup

routes/
└── api.php                  ← semua route API
```

---

## Tim

| Nama | Peran | Durasi |
|---|---|---|
| Mufid Athooyaa | UI/UX | 2 bulan |
| Muhamad Firdaus | Frontend Web | 1 bulan |
| Reihan Diaz Pramudya | Backend | 3 bulan |
| Tegar Desduido Hasbing Mulia | Backend | 3 bulan |

**Mentor:** Dsolve Studio — Prigel Unnestech Batch 7


## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
