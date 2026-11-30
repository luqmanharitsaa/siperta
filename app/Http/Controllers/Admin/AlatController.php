<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AlatRequest;
use App\Models\Alat;
use App\Models\Peminjaman;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** UC-09: Kelola data alat laboratorium. */
class AlatController extends Controller
{
    public function create(): View
    {
        return view('admin.alat.create', [
            'alat' => new Alat(['jumlah_stok' => 0, 'stok_perlu_kalibrasi' => 0, 'stok_rusak' => 0]),
            'kategoris' => $this->kategoris(),
        ]);
    }

    public function store(AlatRequest $request): RedirectResponse
    {
        $alat = Alat::create($request->validated());

        return redirect()->route('admin.fasilitas.index', ['tab' => 'alat'])
            ->with('success', "Alat {$alat->nama_alat} berhasil ditambahkan.");
    }

    public function edit(Alat $alat): View
    {
        return view('admin.alat.edit', [
            'alat' => $alat,
            'kategoris' => $this->kategoris(),
        ]);
    }

    public function update(AlatRequest $request, Alat $alat): RedirectResponse
    {
        DB::transaction(function () use ($request, $alat) {
            // Kunci baris stok selama update agar tidak bertabrakan dengan proses peminjaman.
            Alat::whereKey($alat->id)->lockForUpdate()->firstOrFail();
            $alat->update($request->validated());
        });

        return redirect()->route('admin.fasilitas.index', ['tab' => 'alat'])
            ->with('success', "Data alat {$alat->nama_alat} berhasil diperbarui.");
    }

    public function destroy(Alat $alat): RedirectResponse
    {
        $error = DB::transaction(function () use ($alat) {
            $locked = Alat::whereKey($alat->id)->lockForUpdate()->firstOrFail();

            $dipinjam = $locked->peminjamans()->where('status', Peminjaman::STATUS_DIPINJAM)->count();
            if ($dipinjam > 0) {
                return "Alat {$locked->nama_alat} tidak dapat dihapus karena masih sedang dipinjam ({$dipinjam} transaksi).";
            }

            $aktif = $locked->peminjamans()->whereIn('status', Peminjaman::STATUS_AKTIF)->count();
            if ($aktif > 0) {
                return "Alat {$locked->nama_alat} tidak dapat dihapus karena masih ada {$aktif} pengajuan yang menunggu verifikasi atau sudah disetujui.";
            }

            if ($locked->peminjamans()->exists()) {
                return "Alat {$locked->nama_alat} tidak dapat dihapus karena memiliki riwayat peminjaman. Pindahkan unitnya ke Stok Rusak atau set stok menjadi 0 bila alat tidak lagi dipakai.";
            }

            $locked->delete();

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return redirect()->route('admin.fasilitas.index', ['tab' => 'alat'])
            ->with('success', "Alat {$alat->nama_alat} berhasil dihapus.");
    }

    /** @return array<int, string> */
    private function kategoris(): array
    {
        return Alat::query()->distinct()->orderBy('kategori')->pluck('kategori')->all();
    }
}
