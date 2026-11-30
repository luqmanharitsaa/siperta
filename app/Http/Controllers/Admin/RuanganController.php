<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RuanganRequest;
use App\Models\Peminjaman;
use App\Models\Ruangan;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/** UC-10: Kelola data ruangan. */
class RuanganController extends Controller
{
    public function create(): View
    {
        return view('admin.ruangan.create', ['ruangan' => new Ruangan(['status' => Ruangan::STATUS_TERSEDIA])]);
    }

    public function store(RuanganRequest $request): RedirectResponse
    {
        $ruangan = Ruangan::create($request->validated());

        return redirect()->route('admin.fasilitas.index', ['tab' => $this->tabUntuk($ruangan)])
            ->with('success', "Ruangan {$ruangan->nama_ruang} berhasil ditambahkan.");
    }

    public function edit(Ruangan $ruangan): View
    {
        return view('admin.ruangan.edit', ['ruangan' => $ruangan]);
    }

    public function update(RuanganRequest $request, Ruangan $ruangan): RedirectResponse
    {
        $ruangan->update($request->validated());

        return redirect()->route('admin.fasilitas.index', ['tab' => $this->tabUntuk($ruangan)])
            ->with('success', "Data ruangan {$ruangan->nama_ruang} berhasil diperbarui.");
    }

    public function destroy(Ruangan $ruangan): RedirectResponse
    {
        $error = DB::transaction(function () use ($ruangan) {
            // Kunci baris ruangan agar tidak ada pengajuan baru yang masuk di tengah pengecekan.
            $locked = Ruangan::whereKey($ruangan->id)->lockForUpdate()->firstOrFail();

            $aktif = $locked->peminjamans()->whereIn('status', Peminjaman::STATUS_AKTIF)->count();
            if ($aktif > 0) {
                return "Ruangan {$locked->nama_ruang} tidak dapat dihapus karena masih memiliki {$aktif} peminjaman aktif (menunggu verifikasi, disetujui, atau sedang dipinjam).";
            }

            if ($locked->peminjamans()->exists()) {
                return "Ruangan {$locked->nama_ruang} tidak dapat dihapus karena memiliki riwayat peminjaman. Ubah statusnya menjadi Perbaikan bila ruangan tidak lagi dipakai.";
            }

            $locked->delete();

            return null;
        });

        if ($error) {
            return back()->with('error', $error);
        }

        return redirect()->route('admin.fasilitas.index', ['tab' => $this->tabUntuk($ruangan)])
            ->with('success', "Ruangan {$ruangan->nama_ruang} berhasil dihapus.");
    }

    private function tabUntuk(Ruangan $ruangan): string
    {
        return match ($ruangan->gedung) {
            'Gedung DSFD' => 'dsfd',
            'Gedung L' => 'gedung-l',
            default => 'semua',
        };
    }
}
