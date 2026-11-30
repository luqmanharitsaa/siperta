<?php

namespace App\Http\Controllers\Peminjam;

use App\Http\Controllers\Controller;
use App\Models\Peminjaman;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** UC-06: Status & riwayat peminjaman milik user + e-tiket PDF (Figma 2003:7742 / 8031, tiket 11920). */
class RiwayatController extends Controller
{
    public const FILTER = [
        'menunggu' => ['Menunggu Verifikasi', [Peminjaman::STATUS_MENUNGGU]],
        'disetujui' => ['Disetujui', [Peminjaman::STATUS_DISETUJUI]],
        'dipinjam' => ['Dipinjam', [Peminjaman::STATUS_DIPINJAM]],
        'ditolak' => ['Ditolak', [Peminjaman::STATUS_DITOLAK]],
        'selesai' => ['Selesai', [Peminjaman::STATUS_DIKEMBALIKAN, Peminjaman::STATUS_BERMASALAH]],
    ];

    public function index(Request $request): View
    {
        $user = $request->user();
        $input = Validator::make($request->only('status', 'q'), [
            'status' => ['nullable', Rule::in(array_keys(self::FILTER))],
            'q' => ['nullable', 'string', 'max:100'],
        ])->valid();

        $status = $input['status'] ?? null;
        $term = trim($input['q'] ?? '');
        $pattern = '%'.addcslashes($term, '\\%_').'%';

        // Anti-IDOR: semua query dibatasi ke transaksi milik user yang login.
        $items = Peminjaman::milik($user)
            ->with(['alat:id,nama_alat,kategori', 'ruangan:id,nama_ruang,gedung,lantai'])
            ->when($status, fn ($q) => $q->whereIn('status', self::FILTER[$status][1]))
            ->when($term !== '', fn ($q) => $q->where(fn ($w) => $w
                ->whereLike('kode_booking', $pattern)
                ->orWhereLike('keperluan', $pattern)
                ->orWhereHas('ruangan', fn ($r) => $r->whereLike('nama_ruang', $pattern))
                ->orWhereHas('alat', fn ($a) => $a->whereLike('nama_alat', $pattern))))
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $perStatus = Peminjaman::milik($user)->selectRaw('status, COUNT(*) AS total')->groupBy('status')->pluck('total', 'status');

        return view('peminjam.riwayat.index', [
            'items' => $items,
            'status' => $status,
            'term' => $term,
            'stat' => [
                'total' => (int) $perStatus->sum(),
                'menunggu' => (int) $perStatus->get(Peminjaman::STATUS_MENUNGGU, 0),
                'aktif' => (int) $perStatus->get(Peminjaman::STATUS_DISETUJUI, 0) + (int) $perStatus->get(Peminjaman::STATUS_DIPINJAM, 0),
            ],
        ]);
    }

    /** E-tiket PDF. Policy cetakEtiket: pemilik + status Disetujui, selain itu HTTP 403. */
    public function etiket(Peminjaman $peminjaman): Response
    {
        Gate::authorize('cetakEtiket', $peminjaman);

        $peminjaman->load(['user', 'alat', 'ruangan', 'verifikator:id,nama']);

        $logo = public_path('images/logo-unj.png');

        return Pdf::loadView('pdf.etiket', [
            'p' => $peminjaman,
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null,
            'dicetak' => now(),
        ])
            ->setPaper('a5', 'landscape')
            // Subsetting: hanya glyph yang dipakai yang disematkan (ukuran PDF jauh lebih kecil).
            ->setOption(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans', 'isFontSubsettingEnabled' => true])
            ->download("e-tiket-{$peminjaman->kode_booking}.pdf");
    }
}
