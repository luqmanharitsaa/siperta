<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Http\Requests\Peminjam\PeminjamanRequest;
use App\Models\Alat;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

/** UC-04 & UC-05: Formulir pengajuan peminjaman alat / ruangan (Figma 2003:7554). */
class PeminjamanController extends Controller
{
    public function create(Request $request): View
    {
        $jenis = $request->query('jenis') === Peminjaman::JENIS_ALAT ? Peminjaman::JENIS_ALAT : Peminjaman::JENIS_RUANGAN;
        $slot = KatalogRuanganController::slotDefault();

        // Nilai awal dari tombol "Pinjam" / "Booking" di katalog. old() tetap diutamakan di view.
        $prefill = [
            'alat_id' => $request->integer('alat_id') ?: null,
            'ruangan_id' => $request->integer('ruangan_id') ?: null,
            'tanggal_pinjam' => $this->tanggalValid($request->query('tanggal')) ?? $slot['tanggal'],
            'jam_mulai' => $this->jamValid($request->query('jam_mulai')) ?? substr($slot['mulai'], 0, 5),
            'jam_selesai' => $this->jamValid($request->query('jam_selesai')) ?? substr($slot['selesai'], 0, 5),
        ];

        return view('peminjam.peminjaman.create', [
            'jenis' => old('jenis', $jenis),
            'prefill' => $prefill,
            'alats' => Alat::query()->orderBy('nama_alat')->get(['id', 'nama_alat', 'kategori', 'jumlah_stok', 'stok_perlu_kalibrasi', 'stok_rusak', 'kondisi']),
            'ruangans' => Ruangan::query()->orderBy('gedung')->orderBy('nama_ruang')->get(['id', 'nama_ruang', 'gedung', 'lantai', 'kapasitas', 'status']),
        ]);
    }

    public function store(PeminjamanRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $user = $request->user();
        $path = null;

        try {
            $peminjaman = DB::transaction(function () use ($data, $user, &$path) {
                $otomatis = Peminjaman::disetujuiOtomatis($data['jenis'], $data['kategori_kegiatan']);

                // Alat: baris dikunci & stok baik dicek. Ruangan: baris dikunci & anti-bentrok dicek.
                $alat = $data['jenis'] === Peminjaman::JENIS_ALAT ? $this->kunciDanCekAlat($data) : null;
                if (! $alat) {
                    $this->kunciDanCekRuangan($data);
                }

                // Auto-approve alat: stok baik langsung dikurangi di transaksi & kunci yang sama.
                if ($alat && $otomatis) {
                    $alat->jumlah_stok -= (int) $data['jumlah_pinjam'];
                    $alat->save();
                }

                // Surat hanya disimpan untuk ruangan + acara_lain (aturan di Peminjaman::wajibSuratIzin).
                // Kasus lain: file yang terlanjur terkirim diabaikan dan surat_izin_path = null.
                // File baru disimpan setelah semua pengecekan lolos, ke disk privat storage/app/private.
                if (Peminjaman::wajibSuratIzin($data['jenis'], $data['kategori_kegiatan']) && isset($data['surat_izin'])) {
                    $path = $data['surat_izin']->store('surat_izin', 'local');
                }

                $peminjaman = new Peminjaman([
                    'jenis' => $data['jenis'],
                    'alat_id' => $data['alat_id'] ?? null,
                    'ruangan_id' => $data['ruangan_id'] ?? null,
                    'jumlah_pinjam' => $data['jumlah_pinjam'] ?? null,
                    'tanggal_pinjam' => $data['tanggal_pinjam'],
                    'tanggal_kembali' => $data['tanggal_kembali'] ?? null,
                    'jam_mulai' => isset($data['jam_mulai']) ? Peminjaman::normalisasiJam($data['jam_mulai']) : null,
                    'jam_selesai' => isset($data['jam_selesai']) ? Peminjaman::normalisasiJam($data['jam_selesai']) : null,
                    'keperluan' => $data['keperluan'],
                    'kategori_kegiatan' => $data['kategori_kegiatan'],
                    'surat_izin_path' => $path,
                ]);
                $peminjaman->user_id = $user->id;
                $peminjaman->kode_booking = Peminjaman::buatKodeBooking();
                // Otomatis Disetujui tanpa verifikator (verified_by = null), kecuali ruangan acara lain.
                $peminjaman->status = $otomatis ? Peminjaman::STATUS_DISETUJUI : Peminjaman::STATUS_MENUNGGU;
                $peminjaman->save();

                return $peminjaman;
            });
        } catch (Throwable $e) {
            // Transaksi batal: jangan tinggalkan file yatim di storage.
            if ($path) {
                Storage::disk('local')->delete($path);
            }

            throw $e;
        }

        $pesan = $peminjaman->status === Peminjaman::STATUS_DISETUJUI
            ? "Peminjaman {$peminjaman->kode_booking} langsung Disetujui Otomatis oleh Sistem. Silakan cetak E-Tiket PDF di bawah."
            : "Pengajuan {$peminjaman->kode_booking} berhasil dikirim dan berstatus Menunggu Verifikasi admin.";

        return redirect()->route('riwayat.index')->with('success', $pesan);
    }

    /** Kunci baris alat, lalu pastikan stok baik masih cukup (stok bisa berubah sejak form dibuka). */
    private function kunciDanCekAlat(array $data): Alat
    {
        $alat = Alat::whereKey($data['alat_id'])->lockForUpdate()->firstOrFail();

        if (! $alat->bisaDipinjam()) {
            throw ValidationException::withMessages([
                'alat_id' => "Alat {$alat->nama_alat} sedang habis atau tidak tersedia.",
            ]);
        }

        if ((int) $data['jumlah_pinjam'] > $alat->jumlah_stok) {
            throw ValidationException::withMessages([
                'jumlah_pinjam' => "Jumlah pinjam melebihi stok tersedia ({$alat->jumlah_stok} unit).",
            ]);
        }

        return $alat;
    }

    /**
     * Kunci baris ruangan agar dua pengajuan untuk ruangan yang sama diproses bergantian,
     * lalu cek bentrok dengan jadwal yang sudah Disetujui / Dipinjam.
     */
    private function kunciDanCekRuangan(array $data): void
    {
        $ruangan = Ruangan::whereKey($data['ruangan_id'])->lockForUpdate()->firstOrFail();
        $mulai = Peminjaman::normalisasiJam($data['jam_mulai']);
        $selesai = Peminjaman::normalisasiJam($data['jam_selesai']);

        if ($ruangan->status === Ruangan::STATUS_PERBAIKAN) {
            throw ValidationException::withMessages([
                'ruangan_id' => 'Ruangan ini sedang dalam perbaikan dan tidak dapat dipinjam.',
            ]);
        }

        $bentrok = Peminjaman::query()
            ->where('ruangan_id', $ruangan->id)
            ->bentrokDengan($data['tanggal_pinjam'], $mulai, $selesai)
            ->lockForUpdate()
            ->orderBy('jam_mulai')
            ->get(['jam_mulai', 'jam_selesai']);

        if ($bentrok->isEmpty()) {
            return;
        }

        $terisi = $bentrok->map(fn ($p) => substr($p->jam_mulai, 0, 5).'–'.substr($p->jam_selesai, 0, 5))->implode(', ');
        $saran = $this->saranRuangan($ruangan, $data['tanggal_pinjam'], $mulai, $selesai);

        session()->flash('saran_ruangan', $saran->all());

        throw ValidationException::withMessages([
            'jam_mulai' => "Jadwal bentrok: {$ruangan->nama_ruang} sudah terisi pada {$terisi} WIB di tanggal tersebut."
                .($saran->isNotEmpty() ? ' Lihat saran ruangan lain di bawah.' : ' Belum ada ruangan lain yang kosong pada jam tersebut.'),
        ]);
    }

    /**
     * Ruangan lain yang kosong di tanggal & jam yang sama. Ruangan di gedung yang sama diprioritaskan.
     *
     * @return Collection<int, array{id: int, nama: string, lokasi: string, kapasitas: int}>
     */
    private function saranRuangan(Ruangan $asal, string $tanggal, string $mulai, string $selesai): Collection
    {
        $terpakai = Peminjaman::query()->bentrokDengan($tanggal, $mulai, $selesai)->select('ruangan_id');

        return Ruangan::query()
            ->whereKeyNot($asal->id)
            ->where('status', Ruangan::STATUS_TERSEDIA)
            ->whereNotIn('id', $terpakai)
            ->orderByRaw('CASE WHEN gedung = ? THEN 0 ELSE 1 END', [$asal->gedung])
            ->orderByRaw('ABS(kapasitas - ?)', [$asal->kapasitas])
            ->limit(4)
            ->get()
            ->map(fn (Ruangan $r) => [
                'id' => $r->id,
                'nama' => $r->nama_ruang,
                'lokasi' => "{$r->gedung} · Lantai {$r->lantai}",
                'kapasitas' => $r->kapasitas,
            ]);
    }

    private function tanggalValid(?string $value): ?string
    {
        return is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $value) && strtotime($value) !== false ? $value : null;
    }

    private function jamValid(?string $value): ?string
    {
        return is_string($value) && preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value : null;
    }
}
