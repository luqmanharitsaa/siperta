# SIPERTA — Sistem Informasi Peminjaman Sarana dan Prasarana Laboratorium FT UNJ

SIPERTA adalah aplikasi web untuk mengelola peminjaman **ruangan** dan **alat laboratorium** di Fakultas Teknik Universitas Negeri Jakarta. Mahasiswa dan dosen mengajukan peminjaman secara daring, admin laboratorium memverifikasi, mencatat serah-terima dan pengembalian, lalu menarik laporan rekapitulasi dalam format PDF dan Excel.

## Fitur Utama

### Sisi Peminjam (mahasiswa / dosen)
- **Login dengan NIM/NIP** dan password, dibatasi 5 percobaan gagal per NIM/NIP + IP.
- **Beranda** berisi ringkasan status pengajuan milik sendiri dan status fasilitas terkini.
- **Daftar Ruangan** (`/ruangan`): filter tanggal, jam mulai–selesai, gedung, lantai, dan pencarian nama. Status *Tersedia / Dipakai / Perbaikan* dihitung real-time dari jadwal yang sudah disetujui, lengkap dengan detail jadwal yang terisi.
- **Katalog Alat** (`/alat`): pencarian, filter kategori, dan filter ketersediaan. Alat dengan stok 0 diberi badge *Habis / Tidak Tersedia* dan tombol pinjamnya dinonaktifkan.
- **Formulir Peminjaman** (`/peminjaman/create`) untuk ruangan atau alat:
  - Validasi stok dan anti-bentrok jadwal di server, di dalam `DB::transaction()` + `lockForUpdate()`.
  - Saran ruangan lain yang kosong jika jadwal bentrok.
  - Kode booking unik `SPR-YYYYMMDD-XXXX`.
- **Status & Riwayat** (`/riwayat`): hanya transaksi milik sendiri, alasan penolakan tampil jelas, dan **E-Tiket PDF** untuk pengajuan berstatus *Disetujui*.
- **Panduan & FAQ** (`/panduan`).

### Sisi Admin Laboratorium
- **Dashboard statistik**: 4 kartu metrik real-time, grafik tren mingguan/bulanan (Chart.js), fasilitas terpopuler, dan jadwal hari ini.
- **Verifikasi Peminjaman**:
  - **Setujui**: stok alat dikurangi; untuk ruangan dicek ulang bentrok jadwal.
  - **Tolak**: wajib mengisi alasan.
  - **Serahkan Alat**: status *Disetujui* → *Dipinjam*.
  - Surat izin dibuka dari disk privat lewat rute terproteksi.
- **Pengembalian Alat**:
  - Kondisi *Baik*: status menjadi *Dikembalikan* dan stok pulih.
  - Kondisi *Rusak/Hilang*: catatan wajib, status menjadi *Bermasalah*, dan stok tidak kembali.
  - Keterlambatan dicatat otomatis.
- **Jadwal & Kalender** dalam tampilan bulan, minggu, dan hari.
- **Manajemen Ruangan & Alat** (CRUD):
  - Validasi kapasitas > 0, stok ≥ 0, dan nama ruangan unik.
  - Fasilitas yang masih berelasi dengan peminjaman tidak bisa dihapus.
- **Laporan & Rekapitulasi**:
  - Filter tanggal, kategori, status, dan prodi/organisasi.
  - Ringkasan statistik dan rekap per unit.
  - **Download PDF** dan **Export Excel (.xlsx)**.
- **Kelola Pengguna**: tambah, edit, reset password, dan hapus akun, dengan proteksi agar admin tidak bisa menghapus atau menurunkan role dirinya sendiri.

### Aturan Bisnis Penting
| Aturan | Keterangan |
|---|---|
| Role | Hanya `peminjam` dan `admin`; RBAC lewat middleware, peminjam yang membuka `/admin/*` mendapat **403** |
| Status | `Menunggu Verifikasi` → `Disetujui` / `Ditolak` → `Dipinjam` (alat) → `Dikembalikan` / `Bermasalah` |
| Stok alat | Berkurang saat **disetujui**, bertambah kembali saat **dikembalikan baik** |
| Anti-bentrok | Ruangan yang sama, tanggal sama, jam beririsan dengan jadwal *Disetujui/Dipinjam* ditolak |
| Surat izin PDF | **Wajib hanya** untuk peminjaman *ruangan* dengan kategori *Acara Lain / Kegiatan di Luar Kelas* (PDF, maks. 2 MB). Ruangan untuk *Keperluan Kelas* dan semua peminjaman *alat* tidak memerlukan surat |
| Anti-IDOR | E-tiket dan surat izin hanya bisa dibuka pemiliknya (surat juga oleh admin); akses lain mendapat **403** |

## Tech Stack

| Lapisan | Teknologi |
|---|---|
| Backend | **Laravel 13**, **PHP 8.3** |
| Database | **PostgreSQL 16+** (dikembangkan di PostgreSQL 19, sintaks kompatibel 16+) |
| Frontend | Blade Templates, **Tailwind CSS 4**, **Vite 8**, Lucide Icons (inline SVG), Chart.js 4 |
| Dokumen | **barryvdh/laravel-dompdf** (E-Tiket & Laporan PDF), **openspout/openspout** (Export Excel `.xlsx`) |
| Pengujian | PHPUnit (Feature Tests, SQLite in-memory) |

## Akun Demo (hasil seeder)

Semua akun memakai password **`password`**.

| Role | NIM / NIP | Nama |
|---|---|---|
| Admin | `198501012010` | Admin Laboratorium FT UNJ |
| Peminjam | `1519625067` | Peminjam Satu |
| Peminjam | `1519625072` | Peminjam Dua |

Seeder juga membuat 6 ruangan (Gedung DSFD & Gedung L) dan 6 alat, termasuk 1 alat berstok 0 untuk pengujian.

> ⚠️ Akun demo hanya untuk lingkungan lokal/pengembangan. Ganti atau hapus sebelum dipakai di server produksi.

## Instalasi Lokal

### Prasyarat
- PHP **8.3** dengan ekstensi: `pdo_pgsql`, `pgsql`, `zip`, `gd`, `mbstring`, `fileinfo`, `dom`, `xml` (dan `pdo_sqlite` untuk menjalankan test).
- Composer 2
- Node.js 20+ dan npm
- PostgreSQL 16 atau lebih baru

Cek ekstensi dengan `php -m`. Pengguna Laragon di Windows biasanya perlu mengaktifkan `extension=zip` di `php.ini` (dibutuhkan untuk Export Excel), lalu me-restart server.

### Langkah-langkah

```bash
# 1. Clone repositori
git clone https://github.com/luqmanharitsaa/siperta.git
cd siperta

# 2. Install dependensi PHP & JavaScript
composer install
npm install

# 3. Salin konfigurasi lingkungan
cp .env.example .env          # Windows PowerShell: Copy-Item .env.example .env
```

Buka `.env`, lalu isi kredensial PostgreSQL lokal Anda:

```dotenv
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=siperta_db
DB_USERNAME=postgres
DB_PASSWORD=isi_password_postgres_anda
```

Buat database kosong (sekali saja):

```bash
createdb -U postgres siperta_db
# atau: psql -U postgres -c "CREATE DATABASE siperta_db;"
```

Lanjutkan:

```bash
# 4. Generate application key
php artisan key:generate

# 5. Buat tabel + data awal (akun demo, ruangan, alat)
php artisan migrate:fresh --seed

# 6. Hubungkan folder storage publik (public/storage -> storage/app/public)
php artisan storage:link

# 7. Build aset frontend
npm run build

# 8. Jalankan server
php artisan serve
```

Buka **http://127.0.0.1:8000**, lalu login dengan salah satu akun demo di atas.

> Untuk pengembangan dengan hot reload, jalankan `npm run dev` di terminal terpisah (atau `composer run dev` untuk menjalankan server, queue, dan Vite sekaligus).

### Konfigurasi Opsional (`.env`)

| Variabel | Fungsi |
|---|---|
| `SIPERTA_WA_ADMIN` | Nomor WhatsApp admin (format `628xxxxxxxxxx`) untuk tombol *Hubungi Admin via WA* di halaman Panduan. Kosong = tombol disembunyikan |
| `SIPERTA_URL_WEBSITE`, `SIPERTA_URL_INSTAGRAM`, `SIPERTA_URL_YOUTUBE` | Tautan di footer. Kosong = tautan disembunyikan |

## Menjalankan Automated Test

```bash
php artisan test
```

Test memakai **SQLite in-memory** (diatur di `phpunit.xml`), jadi tidak menyentuh database PostgreSQL lokal. Cakupannya meliputi:

| Kode | Skenario | Lokasi utama |
|---|---|---|
| UT-01 | Login valid/invalid admin & peminjam, throttle, logout | `tests/Feature/AuthTest.php` |
| ST-01 | RBAC semua rute `/admin/*` & peminjam, anti-IDOR e-tiket & surat izin | `tests/Feature/Audit/KeamananAksesTest.php` |
| UT-09 / UT-10 | Validasi CRUD alat & ruangan, proteksi hapus | `tests/Feature/Admin/FasilitasManagementTest.php` |
| UT-04 / UT-05 | Validasi stok, anti-bentrok jadwal, surat izin kondisional | `tests/Feature/Peminjam/PengajuanPeminjamanTest.php`, `KategoriSuratIzinTest.php` |
| IT-01 / IT-02 | Siklus penuh pengajuan → disetujui → dipinjam → dikembalikan / bermasalah | `tests/Feature/Audit/SiklusPeminjamanTest.php` |
| UC-06 | E-tiket hanya untuk status *Disetujui* | `tests/Feature/Peminjam/RiwayatEtiketTest.php` |
| UC-07 / UC-08 | Verifikasi admin & pengembalian alat | `tests/Feature/Admin/VerifikasiTest.php`, `PengembalianTest.php` |
| UC-11 | Filter laporan, data kosong, export PDF & Excel | `tests/Feature/Admin/LaporanTest.php` |

## Struktur Singkat

```
app/
├── Http/Controllers/Admin/      # Dashboard, Verifikasi, Pengembalian, Kalender, Fasilitas, Laporan, User
├── Http/Controllers/Peminjam/   # Beranda, Katalog, Formulir, Riwayat & E-Tiket
├── Http/Requests/               # Validasi form (FormRequest)
├── Models/                      # User, Ruangan, Alat, Peminjaman
├── Policies/PeminjamanPolicy.php# Aturan anti-IDOR surat izin & e-tiket
└── Support/                     # LaporanFilter & LaporanExcel
resources/views/                 # Blade: layouts, peminjam, admin, pdf, components
docs/figma-links.md              # Daftar frame Figma (node-id) acuan desain
```

## Keamanan

- File sensitif (`.env`, `.kiro/settings/mcp.json`) dan file upload **tidak** di-commit (lihat `.gitignore`).
- Surat izin disimpan di disk privat `storage/app/private/surat_izin` dengan nama acak, dan hanya dilayani lewat `/surat-izin/{id}` setelah pengecekan Policy.
- Kolom sensitif (`role`, `status`, `verified_by`, `user_id`, `kode_booking`) tidak mass-assignable, sehingga tidak bisa dipalsukan dari form.
- Seluruh query memakai parameter binding; pencarian case-insensitive memakai `ILIKE` PostgreSQL.

---

Dikembangkan untuk Laboratorium Fakultas Teknik, Universitas Negeri Jakarta.
