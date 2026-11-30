---
inclusion: always
---

# SIPERTA â€“ Aturan Arsitektur Wajib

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

## Konsistensi Data
- Validasi stok alat dan anti-bentrok jadwal ruangan wajib dijalankan di dalam `DB::transaction()` dengan `lockForUpdate()` pada baris yang dicek.

## Keamanan
- RBAC ketat lewat middleware role pada setiap route group (`peminjam`, `admin`).
- Anti-IDOR: peminjam hanya boleh melihat/mencetak transaksi miliknya sendiri (cek kepemilikan via Policy/Gate atau scope query `user_id = auth()->id()`).
- Upload surat izin: wajib `file|mimes:pdf|max:2048` (PDF, maks 2 MB), simpan di disk non-publik atau dengan nama acak.
- Rahasia (API key, token, password) hanya di `.env` / `.kiro/settings/mcp.json`, keduanya tidak boleh di-commit.
