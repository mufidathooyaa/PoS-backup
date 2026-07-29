# Dokumen Kebutuhan Produk (PRD)
## PoS Kasir
**Dsolve Studio - Prigel Unnestech #6**
*PRD proyek mandiri untuk peserta magang*

| Atribut | Nilai |
|---|---|
| Versi | 2.0 — versi peserta magang |
| Status | Dokumen penugasan dan acuan pelaksanaan proyek mandiri |
| Tanggal penyusunan | 6 Juli 2026 |
| Durasi eksekusi | 3 bulan sejak kickoff — mengikuti periode magang tim |
| Tim peserta | 4 peserta |

**Kedudukan dokumen:** PRD ini diberikan kepada peserta sebagai brief proyek magang mandiri. Peserta bertanggung jawab merencanakan, membangun, menguji, mendemonstrasikan, dan mendokumentasikan hasil sesuai durasi magang. Mentor memberikan arahan, review, dan keputusan scope, tetapi bukan pelaksana harian proyek. Setiap batch diperlakukan sebagai proyek yang berdiri sendiri; kelanjutan oleh perusahaan atau batch berikutnya bersifat opsional dan berada di luar penilaian peserta.

**Batas penggunaan:** Target bawaan adalah prototipe atau MVP pada lingkungan demo/test. Penggunaan produksi, operasi jangka panjang, anggaran, kepemilikan sistem setelah magang, dan roadmap bisnis akan diatur dalam dokumen internal perusahaan yang terpisah.

---

## 01. Ringkasan Produk

### 1.1 Latar belakang dan visi

**Visi produk.** Sistem kasir yang cepat dan andal untuk operasional pilot skala kecil hingga menengah, yang mencatat penjualan secara akurat, memperbarui inventaris, mendukung akuntabilitas shift, dan memberikan laporan harian yang dapat ditindaklanjuti kepada pemilik.

**Pernyataan masalah.** Alur kerja kasir manual atau terfragmentasi menyebabkan checkout lambat, record stok tidak konsisten, akuntabilitas lemah untuk pembatalan/retur, serta keterlambatan visibilitas bisnis. MVP harus memprioritaskan keandalan checkout dan kontrol operasional yang jelas.

**Target akhir magang.** MVP atau prototipe yang dapat didemonstrasikan end-to-end, disertai source code, bukti pengujian, dokumentasi setup, catatan keterbatasan, dan presentasi hasil.

### 1.2 Tujuan

- Menyelesaikan alur checkout umum dengan cepat dan pelatihan minimal.
- Memastikan transaksi yang dikonfirmasi dan pergerakan stok konsisten serta dapat diaudit.
- Menyediakan penutupan shift, rekonsiliasi kas, ringkasan penjualan, dan visibilitas stok rendah.
- Beroperasi dengan aman selama gangguan konektivitas singkat dan melakukan sinkronisasi tanpa penjualan ganda.

### 1.3 Bukan tujuan

- Buku besar akuntansi lengkap, payroll, rangkaian procurement, atau ERP enterprise.
- Integrasi produksi yang belum disetujui dengan bank, payment processor, otoritas pajak, atau settlement marketplace.
- Optimasi multi-gudang tingkat lanjut, demand forecasting, atau pembelian otomatis dalam MVP.
- Marketplace loyalitas pelanggan dan mesin promosi kompleks, kecuali diprioritaskan secara terpisah.

### 1.4 Ruang lingkup magang

| Termasuk dalam target magang | Di luar target / fase lanjutan |
|---|---|
| Outlet/pengguna/role, katalog, keranjang, diskon/pajak dasar, pembayaran tunai dan metode manual yang disetujui. | Integrasi payment gateway produksi, settlement bank, akuntansi/ERP lengkap, dan multicabang kompleks. |
| Struk, pergerakan stok, buka/tutup shift, laporan harian, dan audit tindakan sensitif. | Redesain besar atau penambahan banyak layar setelah anggota frontend selesai. |
| Layar kasir dan admin minimum yang diselesaikan pada bulan pertama. | Dukungan seluruh printer/scanner tanpa perangkat target yang disepakati. |
| Refund dan operasi offline singkat sebagai fitur bersyarat setelah transaksi inti stabil. | |

---

## 02. Pengguna dan Perjalanan Kritis

### 2.1 Target pengguna

| Pengguna | Kebutuhan utama |
|---|---|
| Kasir | Memulai shift, memindai/memilih produk, menerapkan penyesuaian yang diizinkan, menerima pembayaran, dan menerbitkan struk. |
| Supervisor | Menyetujui tindakan terlindungi, menangani retur, meninjau exception, dan menutup shift. |
| Pemilik / administrator | Mengelola katalog, pengguna, harga, inventaris, outlet, dan laporan. |
| Operator inventaris | Menerima stok, menyesuaikan jumlah dengan alasan, dan menyelidiki selisih. |

### 2.2 Perjalanan pengguna kritis

1. Admin menyiapkan outlet, katalog, harga, pajak, metode pembayaran, pengguna, dan hak akses.
2. Kasir membuka shift, memindai/mencari produk, mengubah keranjang, menerapkan diskon yang diizinkan, dan menerima pembayaran.
3. Sistem menghasilkan struk dan pergerakan stok yang dapat ditelusuri.
4. Supervisor menangani pembatalan, refund, perubahan harga, penyesuaian stok, dan selisih shift.
5. Pemilik meninjau penjualan, pembayaran, stok, refund, dan produk terlaris.
6. Saat koneksi terganggu, transaksi yang diizinkan diantrikan secara aman lalu disinkronkan tanpa duplikasi.

---

## 03. Tim Magang dan Pelaksanaan Mandiri

**Penyesuaian durasi tim:** Tim terdiri dari 4 peserta dengan durasi berbeda. Frontend tersedia selama 1 bulan, UI/UX selama 2 bulan, dan dua backend selama 3 bulan. Layar kritis, design system, serta kontrak API perlu ditetapkan lebih awal. Setelah durasi masing-masing berakhir, peserta tidak berkewajiban melanjutkan dukungan; anggota yang masih aktif hanya menyelesaikan target proyek sesuai perannya.

### 3.1 Daftar peserta

| Nama | Program studi | Peran | Durasi | Tanggung jawab utama |
|---|---|---|---|---|
| Mufid Athooyaa | Teknik Komputer | UI/UX | 2 bulan | Riset alur kasir, desain layar cepat, prototipe, design system, usability test, dan design QA. |
| Muhamad Firdaus | Teknik Elektro | Frontend Web | 1 bulan | Implementasi layar kritis kasir/admin, integrasi API dasar, state transaksi, responsivitas, dan penyelesaian dan dokumentasi frontend. |
| Reihan Diaz Pramudya | Teknik Komputer | Backend | 3 bulan | Domain transaksi/pembayaran, shift, reporting, audit, keamanan, deployment, dan integrasi. |
| Tegar Desduido Hasbing Mulia | Teknik Komputer | Backend | 3 bulan | Katalog, stok/pergerakan, refund, offline queue, pengujian, observability, dan dokumentasi API. |

### 3.2 Prinsip pelaksanaan mandiri

- Tim menyusun pembagian tugas, backlog, jadwal, standar coding, dan mekanisme review secara mandiri berdasarkan PRD ini.
- Mentor berperan sebagai pemberi brief, reviewer milestone, dan pihak eskalasi ketika terdapat blocker atau keputusan scope.
- Keputusan teknis penting harus dicatat dalam log keputusan; perubahan scope wajib disepakati sebelum dikerjakan.
- Setiap batch tidak wajib melanjutkan kode atau sistem dari batch sebelumnya. Penggunaan aset lama hanya dilakukan bila relevan, dapat dijalankan, terdokumentasi, dan disetujui mentor.
- Keberhasilan peserta dinilai dari kualitas proses dan hasil dalam masa magang, bukan dari kemampuan menjaga sistem setelah periode magang berakhir.

### 3.3 Batas tanggung jawab dan penyelesaian

- Setiap peserta menyelesaikan deliverable perannya sebelum hari terakhir: source code, dokumentasi setup, bukti pengujian, catatan pekerjaan selesai/belum selesai, dan materi demo.
- Komponen yang belum memenuhi Definition of Done harus dicatat sebagai backlog atau known limitation dan tidak boleh diklaim selesai.
- Penyerahan hasil tidak berarti peserta wajib menjadi pengelola sistem setelah magang. Keputusan untuk melanjutkan, menggabungkan, atau menghentikan proyek menjadi kewenangan perusahaan melalui proses internal terpisah.
- Apabila durasi anggota tim berbeda, komponen milik peserta yang berakhir lebih awal harus ditutup, diuji, dan didokumentasikan sebelum masa magangnya selesai.

---

## 04. Kebutuhan Fungsional

**Keterangan target:** MVP magang = harus diselesaikan dalam durasi tim peserta. Bersyarat = dikerjakan hanya jika aset, mentor, dan waktu tersedia. Backlog lanjutan = tetap menjadi kebutuhan produk, tetapi tidak menjadi komitmen magang saat ini.

| ID | Prioritas / target | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| POSFR-01 | Wajib / MVP magang | Mengelola toko/outlet, pengguna, peran kasir, izin supervisor, dan status shift. | Kasir tidak dapat bertransaksi di luar shift terbuka; tindakan terlindungi memerlukan izin supervisor dan diaudit. |
| POSFR-02 | Wajib / MVP magang | Mengelola katalog produk dengan kategori, SKU/barcode, unit, harga, status aktif, dan penanda pelacakan stok. | Admin berwenang dapat membuat/mengedit/mengarsipkan produk; produk yang diarsipkan tidak dapat dijual tetapi tetap tercatat dalam riwayat. |
| POSFR-03 | Wajib / MVP magang | Membangun keranjang melalui pencarian, kategori, atau barcode; mengubah jumlah dan menghapus item dengan total yang jelas. | Kasir dapat menyelesaikan keranjang uji berisi 5 item tanpa error reload halaman dan total dihitung ulang dengan benar. |
| POSFR-04 | Wajib / MVP magang | Menerapkan pajak, diskon item/pesanan, dan perubahan harga berwenang yang dikonfigurasi dengan perhitungan transparan. | Pembulatan dan total sesuai dengan contoh yang disetujui; perubahan harga memerlukan peran dan alasan. |
| POSFR-05 | Wajib / MVP magang | Mencatat pembayaran menggunakan metode yang dikonfigurasi, seperti tunai dan metode digital/manual yang disetujui. | Pembayaran yang dikonfirmasi menghasilkan tepat satu record penjualan dan pembayaran yang immutable; submit ganda tidak menduplikasi penjualan. |
| POSFR-06 | Wajib / MVP magang | Menghitung uang kembalian dan mencegah konfirmasi jika jumlah pembayaran tidak mencukupi. | Kasus uji tunai menunjukkan uang kembalian yang benar serta menolak jumlah negatif/tidak mencukupi. |
| POSFR-07 | Wajib / MVP magang | Menghasilkan struk dengan nomor transaksi unik, timestamp, outlet, kasir, item, total, pembayaran, dan referensi retur. | Struk dapat dicetak ulang oleh pengguna berwenang tanpa membuat transaksi baru. |
| POSFR-08 | Wajib / MVP magang | Mendukung hold/resume keranjang dan pembatalan terkendali sebelum pembayaran. | Keranjang yang ditahan dapat diambil kembali oleh pengguna yang diizinkan; pembatalan memerlukan alasan dan meninggalkan event audit. |
| POSFR-09 | Wajib / Bersyarat | Mendukung retur/refund terhadap penjualan asal dengan validasi jumlah dan jendela waktu. | Refund tidak dapat melebihi jumlah yang terjual; stok dan pelaporan diperbarui menggunakan record reversal yang terhubung. |
| POSFR-10 | Wajib / MVP magang | Memperbarui stok menggunakan record pergerakan penjualan, retur, penerimaan, penyesuaian, dan saldo awal. | Stok tersedia sama dengan jumlah seluruh pergerakan; setiap penyesuaian manual memiliki pelaku dan alasan. |
| POSFR-11 | Disarankan / Backlog lanjutan | Menyediakan ambang stok rendah serta peringatan/laporan untuk produk aktif. | Produk di bawah ambang terlihat dan dapat diekspor; perubahan ambang dibatasi berdasarkan peran. |
| POSFR-12 | Wajib / MVP magang | Membuka dan menutup shift kasir dengan kas awal, kas yang diharapkan, kas yang dihitung, dan selisih. | Shift tidak dapat ditutup tanpa kas yang dihitung; selisih dan catatan supervisor disimpan. |
| POSFR-13 | Wajib / MVP magang | Menyediakan laporan harian dan rentang tanggal untuk penjualan kotor, penjualan bersih, diskon, pajak, komposisi pembayaran, pembatalan/refund, dan produk terlaris. | Total laporan direkonsiliasi dengan record transaksi untuk filter yang sama dan dapat diekspor. |
| POSFR-14 | Wajib / Bersyarat | Mendukung operasi offline singkat untuk pencarian katalog dan antrean transaksi menggunakan strategi lokal yang aman. | Pengujian offline mengonfirmasi penjualan satu kali, menampilkan sinkronisasi tertunda, dan menyinkronkan tanpa nomor transaksi ganda. |
| POSFR-15 | Disarankan / Backlog lanjutan | Menyediakan sesi penghitungan inventaris dan alur penyesuaian selisih. | Operator dapat memasukkan jumlah hasil hitung, meninjau selisih, memperoleh persetujuan jika diperlukan, dan mem-posting satu penyesuaian. |
| POSFR-16 | Wajib / MVP magang | Menyediakan tampilan audit untuk perubahan harga, diskon, pembatalan, refund, penyesuaian stok, dan selisih shift. | Supervisor dapat memfilter berdasarkan tanggal, kasir, tindakan, dan transaksi serta tidak dapat mengedit riwayat audit. |

---

## 05. Kebutuhan Bersama dan Nonfungsional

### 5.1 Kapabilitas bersama

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| COMFR-01 | Wajib | Kontrol akses berbasis peran (RBAC) dengan prinsip least privilege sebagai pengaturan awal. | Pengguna hanya dapat mengakses layar, record, dan tindakan yang diberikan kepada perannya; pengujian izin mencakup setiap endpoint yang dilindungi. |
| COMFR-02 | Wajib | Autentikasi aman, pengelolaan sesi, serta reset kata sandi atau alur identity provider yang disetujui. | Sesi yang tidak valid atau kedaluwarsa tidak dapat mengakses data terlindungi; alur reset dibatasi frekuensinya dan diaudit. |
| COMFR-03 | Wajib | Audit trail untuk tindakan penting: membuat, memperbarui, menghapus, menyetujui, membuka kunci, bertransaksi, menilai, dan mengubah status. | Event audit memuat pelaku, timestamp, objek, tindakan, hasil, dan correlation ID; pengguna tidak berwenang tidak dapat mengubah log. |
| COMFR-04 | Wajib | Penanganan error operasional dengan pesan pengguna yang dapat ditindaklanjuti dan diagnostik sisi server. | Error yang ditampilkan kepada pengguna tidak memuat detail sensitif; tim dapat menelusuri setiap kegagalan melalui correlation ID atau request ID. |
| COMFR-05 | Disarankan | Abstraksi channel notifikasi yang dapat dikonfigurasi untuk integrasi email, push notification, atau messaging. | Notifikasi dapat diaktifkan/dinonaktifkan berdasarkan jenis event dan kegagalan dicoba ulang tanpa menduplikasi tindakan yang telah dikonfirmasi. |
| COMFR-06 | Disarankan | Ekspor record operasional penting ke CSV atau format terbuka yang setara. | Pengguna berwenang dapat mengekspor data terfilter dengan kolom, timestamp, dan zona waktu yang konsisten. |

### 5.2 Kebutuhan nonfungsional

| ID | Prioritas | Kebutuhan | Kriteria penerimaan |
|---|---|---|---|
| COMNFR-01 | Wajib | Keamanan: seluruh trafik jaringan dienkripsi; secret tidak disimpan dalam source code; field sensitif dienkripsi atau dilindungi secara irreversible bila diperlukan. | Pemindaian secret otomatis lulus, TLS diaktifkan pada pilot, dan checklist keamanan disetujui sebelum UAT. |
| COMNFR-02 | Wajib | Privasi: hanya mengumpulkan data pribadi yang diperlukan serta menetapkan tujuan, akses, retensi, koreksi, dan prosedur penghapusan. | Inventaris data dan tabel retensi tersedia; penghapusan/anonimisasi diuji untuk satu pengguna representatif. |
| COMNFR-03 | Wajib | Keandalan: tindakan pengguna yang telah dikonfirmasi harus idempotent atau aman secara transaksional untuk mencegah duplikasi dan pembaruan parsial. | Mencoba ulang request yang telah dikonfirmasi tidak menghasilkan transaksi, event, nilai, atau record status ganda. |
| COMNFR-04 | Wajib | Usability: alur kerja kritis dapat digunakan pada lebar layar laptop umum; halaman publik/pengguna responsif pada lebar layar mobile. | Tidak ada scroll horizontal pada layar target yang disepakati; lima skenario tugas representatif lulus UAT. |
| COMNFR-05 | Disarankan | Aksesibilitas: label semantik, navigasi keyboard, fokus yang terlihat, kontras terbaca, dan alternatif untuk konten nonteks. | Checklist aksesibilitas lulus untuk layar kritis dan tidak ada blocker yang menghalangi penyelesaian hanya dengan keyboard. |
| COMNFR-06 | Wajib | Observability: health endpoint, structured log, counter utama, tingkat error, dan visibilitas latensi. | Operator dapat mengenali status layanan dan kegagalan utama dalam waktu 10 menit menggunakan panduan dashboard/log yang disediakan. |
| COMNFR-07 | Wajib | Backup dan pemulihan: jadwal backup terdokumentasi dan pengujian restore untuk data persisten. | Backup dipulihkan ke lingkungan bersih dan record inti diverifikasi. |
| COMNFR-08 | Disarankan | Maintainability: arsitektur, setup lokal, environment variable, kontrak API, dan proses rilis terdokumentasi. | Anggota tim baru dapat menjalankan proyek hanya dengan petunjuk repositori dan test fixture yang disediakan. |

---

## 06. Metrik, Data, dan Risiko

### 6.1 Metrik keberhasilan pilot

| Metrik | Target pilot | Pengukuran |
|---|---|---|
| Waktu penyelesaian checkout | Median <= 60 detik untuk penjualan tunai standar 5 item setelah onboarding | Pengukuran waktu tugas UAT melalui observasi |
| Integritas transaksi terkonfirmasi | 100% transaksi uji terkonfirmasi dicatat satu kali dengan pembayaran dan pergerakan stok yang sesuai | Pengujian rekonsiliasi otomatis |
| Respons layar | p95 <= 2 detik untuk pencarian katalog, pembaruan keranjang, dan ringkasan laporan pada beban pilot | Telemetri aplikasi |
| Rekonsiliasi shift | 100% shift tertutup memiliki kas yang dihitung, kas yang diharapkan, dan selisih yang tercatat | Laporan audit harian |
| Selisih inventaris | Target pilot <= 2% untuk SKU terkontrol yang dihitung | Perbandingan cycle count |

### 6.2 Model data inti

| Entitas | Data minimum |
|---|---|
| Produk | SKU/barcode, kategori, unit, harga, status aktif, penanda stok |
| Transaksi | Nomor, outlet, shift, kasir, status, total, timestamp |
| Item transaksi | Snapshot produk, jumlah, harga satuan, diskon, pajak, total baris |
| Pembayaran | Metode, jumlah, referensi, status |
| Pergerakan stok | Produk, lokasi, jenis pergerakan, jumlah, sumber, alasan |
| Shift | Kasir, waktu buka/tutup, kas awal, kas yang diharapkan, kas yang dihitung, selisih |

### 6.3 Risiko dan mitigasi

| Risiko | Mitigasi |
|---|---|
| Penjualan ganda saat offline | Gunakan idempotency key, ID transaksi lokal, status sinkronisasi yang terlihat, dan laporan rekonsiliasi. |
| Pembulatan pajak/diskon yang tidak tepat | Tentukan contoh perhitungan sejak awal dan terapkan satu sumber otoritatif perhitungan di backend. |
| Penyalahgunaan oleh kasir | RBAC, persetujuan supervisor, pencatatan alasan, reversal yang immutable, dan tinjauan audit. |
| Penyimpangan stok | Inventaris berbasis pergerakan, sesi penghitungan, definisi unit yang jelas, dan pelaporan selisih. |
| Perluasan ruang lingkup menuju ERP | Pertahankan checkout, pergerakan inventaris, shift, dan pelaporan sebagai batas MVP. |
| Perbedaan durasi anggota tim | Bekukan alur UI dan kontrak API lebih awal; frontend menyelesaikan layar kritis pada bulan pertama, UI/UX menutup dokumentasi desain pada bulan kedua, dan backend menyelesaikan integrasi serta pengujian pada bulan ketiga. |

---

## 07. Roadmap Sesuai Durasi Magang

**Dasar jadwal:** Roadmap berlangsung selama 3 bulan sesuai durasi maksimum tim. Target setiap anggota mengikuti periode magangnya masing-masing. Kelanjutan setelah bulan ke-3 bukan kewajiban peserta dan hanya dilakukan melalui keputusan internal atau brief batch baru.

| Waktu | Fase | Pekerjaan utama | Bukti kelulusan fase |
|---|---|---|---|
| Bulan 1 | Discovery, desain, dan vertical slice | Finalisasi aturan outlet/pajak/diskon; prototipe; bangun auth, katalog, keranjang, checkout, pembayaran, struk, dan layar kritis. | Vertical slice kasir end-to-end; source frontend terdokumentasi dan diserahterimakan. |
| Bulan 2 | Domain operasional | Selesaikan stok/pergerakan, shift, laporan, audit, refund dasar, error handling, dan integrasi dengan UI yang dibekukan. | MVP feature-complete di staging; test data dan skrip UAT. |
| Bulan 3 | Hardening dan rilis | Idempotency, performa, keamanan, backup/restore, offline queue bila layak, UAT, deployment, dokumentasi dan penyerahan hasil. | Release candidate, bukti UAT, runbook, known limitations, backlog lanjutan. |

### 7.1 Ritme kerja

| Ritme | Output wajib |
|---|---|
| Harian | Sinkronisasi singkat, blocker, perubahan risiko, dan pembaruan papan kerja. |
| Mingguan | Perencanaan, demo increment selesai, review defect, dan pembaruan dokumentasi. |
| Akhir fase/bulan | Gerbang kualitas dengan bukti acceptance criteria, test report, dan keputusan scope. |
| Sebelum peserta selesai | Penyerahan hasil teknis, walkthrough, akses repo/environment, serta daftar backlog/known limitations. |

---

## 08. Pengujian, Demo, dan Penyerahan Hasil

### 8.1 Strategi pengujian minimum

| Lapisan | Cakupan minimum |
|---|---|
| Unit/komponen | Aturan domain, perhitungan, transisi status, izin, validasi, dan error handling. |
| API/integrasi | Contract test, autentikasi/RBAC, constraint database, idempotency, retry, dan kompatibilitas client. |
| End-to-end | Perjalanan kritis menggunakan peran, data, kondisi jaringan, dan perangkat/simulator yang realistis. |
| Keamanan/privasi | Matriks otorisasi, session abuse, rate limit, secret scan, logging sensitif, retensi dan penghapusan. |
| Keandalan/performa | Latensi target demo/pilot terbatas, gangguan jaringan, retry, restart, backup/restore, dan pemulihan. |
| Usability | Penyelesaian tugas utama, error state, empty/loading state, layout responsif, dan aksesibilitas dasar. |
| UAT | Persetujuan berbasis skenario oleh mentor, pengguna uji, atau penilai demo dengan bukti hasil. |

### 8.2 Kebijakan defect dan hasil akhir

| Keparahan | Definisi | Tindakan |
|---|---|---|
| P0 - Kritis | Kehilangan data, akses tidak sah, tindakan tidak aman, outage total, atau kerusakan tidak dapat dipulihkan. | Memblokir demo final. |
| P1 - Tinggi | Alur kritis gagal, hasil utama salah, kegagalan izin meluas, atau tanpa workaround. | Memblokir kandidat hasil akhir. |
| P2 - Sedang | Alur terdegradasi tetapi ada workaround atau masalah performa nonkritis. | Perbaiki atau terima eksplisit dengan pemilik/tanggal. |
| P3 - Rendah | Masalah kosmetik/copy/layout kecil. | Dapat masuk backlog. |

### 8.3 Kriteria kelulusan demo final

- Seluruh kebutuhan berlabel MVP magang lulus acceptance criteria atau memiliki pengecualian scope tertulis dari mentor/pemberi brief.
- Perjalanan pengguna kritis dapat didemonstrasikan end-to-end pada environment yang terdokumentasi.
- Tidak ada defect P0/P1 yang terbuka; P2 yang diterima memiliki pemilik, workaround, dan target penyelesaian.
- Checklist keamanan, privasi, backup/restore, logging, dan akses pengguna telah ditinjau.
- Repositori, dokumentasi setup/deployment, API/data model, hasil test/UAT, runbook, dan known limitations telah diserahkan sebagai paket hasil akhir.

---

## 09. Pertanyaan Terbuka dan Keputusan

### 9.1 Keputusan yang harus ditutup

| ID | Pertanyaan | Target keputusan |
|---|---|---|
| Q01 | Outlet pilot, jumlah SKU, volume transaksi, aturan pajak/diskon, dan metode pembayaran apa yang digunakan? | Sebelum akhir fase discovery |
| Q02 | Printer/barcode scanner apa yang tersedia dan siapa yang melakukan pengujian perangkat? | Sebelum akhir fase discovery |
| Q03 | Apakah refund dan offline transaction wajib untuk pilot atau dapat menjadi backlog? | Sebelum akhir fase discovery |
| Q04 | Siapa yang menangani bug frontend setelah bulan pertama? | Sebelum akhir fase discovery |

### 9.2 Log keputusan

| ID | Tanggal / pemilik | Konteks dan opsi | Keputusan / alasan | Dampak |
|---|---|---|---|---|
| DEC-001 | TBD | TBD | TBD | TBD |
| DEC-002 | TBD | TBD | TBD | TBD |
| DEC-003 | TBD | TBD | TBD | TBD |

### 9.3 Persetujuan brief proyek

| Peran | Nama | Tanggal | Status / catatan |
|---|---|---|---|
| Mentor/Pemberi Brief | TBD | TBD | |
| Mentor Teknis | TBD | TBD | |
| Perwakilan Tim | TBD | TBD | |
| Penilai Demo | TBD | TBD | |
