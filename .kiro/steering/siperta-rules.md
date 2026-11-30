---
inclusion: always
---

# SIPERTA – Aturan Arsitektur Wajib

SIPERTA = Sistem Informasi Peminjaman Sarana dan Prasarana Laboratorium FT UNJ.

## Stack
- Laravel 13 (versi terpasang: 13.44.x), PHP 8.3
- PostgreSQL 19 (DB `siperta_db`), tetap pakai sintaks standar yang kompatibel dengan PostgreSQL 16+
- Blade Templates + Tailwind CSS (via Vite)
- Ikon: Lucide Icons / inline SVG

## Kompatibilitas PostgreSQL
- Semua migration, tipe kolom, dan query harus 100% kompatibel dengan PostgreSQL 16+ (server lokal: 19). Jangan pakai fitur yang hanya ada di versi > 16.
- Jangan pakai `enum()` yang kaku. Gunakan kolom `string` + validasi (Rule::in / Enum PHP) dan, bila perlu, CHECK constraint lewat `DB::statement()`.
- Pencarian case-insensitive pakai `ILIKE` atau `LOWER(kolom) LIKE LOWER(?)`, selalu dengan binding parameter.
- Hindari fungsi khusus MySQL (`IFNULL`, `GROUP_CONCAT`, backtick, `DATE_FORMAT`, dll.). Gunakan padanan PostgreSQL (`COALESCE`, `STRING_AGG`, `TO_CHAR`).

## Role & Autentikasi
- Hanya 2 role: `peminjam` dan `admin` (kolom `role` bertipe string + validasi).
- Login menggunakan `nim_nip` dan `password` (bukan email).

## Status Peminjaman
Nilai yang valid (persis, case-sensitive):
- `Menunggu Verifikasi`
- `Disetujui`
- `Ditolak`
- `Dipinjam`
- `Dikembalikan`
- `Bermasalah`

## Kategori Kegiatan & Syarat Surat Izin
- Kolom `peminjamans.kategori_kegiatan` (string + CHECK): `kelas` = "Keperluan Kelas / Perkuliahan", `acara_lain` = "Acara Lain / Kegiatan di Luar Kelas". Wajib dipilih di setiap pengajuan baru; `keperluan` tetap wajib diisi.
- Surat izin PDF **hanya wajib** untuk `jenis = ruangan` + `kategori_kegiatan = acara_lain` (sumber aturan tunggal: `Peminjaman::wajibSuratIzin()`).
- Ruangan + `kelas` dan semua peminjaman alat: tidak ada upload surat. File yang terlanjur terkirim diabaikan dan `surat_izin_path = null`.
- Di UI, jangan tampilkan tautan surat jika `surat_izin_path` null; tampilkan keterangan "Tidak memerlukan surat".

## Persetujuan Otomatis & Alur Pengajuan
- Setelah formulir `/peminjaman/create` berhasil dikirim, redirect ke `/riwayat` dengan flash message sukses.
- Hanya ruangan + `acara_lain` yang berstatus `Menunggu Verifikasi` dan diverifikasi admin. Aturan tunggal: `Peminjaman::disetujuiOtomatis()` = kebalikan `wajibSuratIzin()`.
- Ruangan + `kelas`: cek anti-bentrok di dalam `DB::transaction()` + `lockForUpdate()`; jika kosong langsung `Disetujui` dengan `verified_by = null`.
- Alat (`kelas` maupun `acara_lain`): kunci baris alat, cek `jumlah_stok >= jumlah_pinjam`, langsung kurangi stok baik dan simpan `Disetujui` dengan `verified_by = null`.
- `Disetujui` + `verified_by = null` ditampilkan sebagai **"Disetujui Otomatis oleh Sistem"** (`Peminjaman::isOtomatis()` / `labelVerifikator()`) di E-Tiket, detail, laporan, dan Excel.
- Alat `Disetujui` (termasuk otomatis) tetap tampil di `/admin/verifikasi` (tab **Alat Siap Diambil**) untuk aksi **Serahkan Alat** (`Disetujui` → `Dipinjam`).

## Stok Alat per Kondisi
- `alats.jumlah_stok` = stok kondisi **Baik** yang tersedia untuk dipinjam. `stok_perlu_kalibrasi` dan `stok_rusak` (integer >= 0, CHECK) tidak bisa dipinjam. Total unit = jumlah ketiganya.
- `alats.kondisi` hanya ringkasan, dihitung otomatis saat model disimpan: `Baik` jika stok baik > 0, `Perlu Kalibrasi` jika hanya sisa unit kalibrasi, `Rusak` jika hanya unit rusak. Ubah stok lewat atribut + `save()`, bukan `increment()/decrement()`.
- Ketersediaan & batas maksimal pinjam dihitung **murni dari `jumlah_stok`**. `jumlah_stok == 0` → badge `Habis / Tidak Tersedia`.
- Pengembalian parsial: `jumlah_baik + jumlah_rusak + jumlah_hilang == jumlah_pinjam`. Baik → `jumlah_stok`, Rusak → `stok_rusak`, Hilang → tidak ke stok mana pun. Semua baik → `Dikembalikan`; ada rusak/hilang → `Bermasalah` + catatan wajib (rincian jumlah ditulis otomatis di catatan).

## Konsistensi Data
- Validasi stok alat dan anti-bentrok jadwal ruangan wajib dijalankan di dalam `DB::transaction()` dengan `lockForUpdate()` pada baris yang dicek.

## Keamanan
- RBAC ketat lewat middleware role pada setiap route group (`peminjam`, `admin`).
- Anti-IDOR: peminjam hanya boleh melihat/mencetak transaksi miliknya sendiri (cek kepemilikan via Policy/Gate atau scope query `user_id = auth()->id()`).
- Upload surat izin (jika wajib, lihat aturan kategori di atas): `file|mimes:pdf|extensions:pdf|max:2048` (PDF, maks 2 MB), disimpan di disk privat `local` (`storage/app/private/surat_izin`) dengan nama acak.
- Surat izin hanya disajikan lewat rute `/surat-izin/{peminjaman}` (Policy `lihatSurat`: pemilik atau admin, selain itu 403; tanpa file 404).
- Rahasia (API key, token, password) hanya di `.env` / `.kiro/settings/mcp.json`, keduanya tidak boleh di-commit.
