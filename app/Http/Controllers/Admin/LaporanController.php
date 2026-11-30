<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Support\LaporanExcel;
use App\Support\LaporanFilter;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** UC-11: Laporan & Rekapitulasi (Figma 2003:9969). */
class LaporanController extends Controller
{
    public function index(Request $request): View
    {
        $filter = LaporanFilter::dari($request->query());

        return view('admin.laporan.index', [
            'filter' => $filter,
            'ringkasan' => $filter->ringkasan(),
            'items' => $filter->transaksi()->paginate(15)->appends($filter->toQuery()),
            'opsiProdi' => LaporanFilter::opsiProdi(),
            'filterErrors' => $filter->errors,
        ]);
    }

    public function pdf(Request $request): Response|RedirectResponse
    {
        $filter = LaporanFilter::dari($request->query());
        if ($tolak = $this->tolakEkspor($filter)) {
            return $tolak;
        }

        $logo = public_path('images/logo-unj.png');

        return Pdf::loadView('pdf.laporan', [
            'filter' => $filter,
            'ringkasan' => $filter->ringkasan(),
            'items' => $filter->transaksi()->get(),
            'logo' => is_file($logo) ? 'data:image/png;base64,'.base64_encode(file_get_contents($logo)) : null,
            'dicetak' => now(),
            'admin' => $request->user(),
        ])
            ->setPaper('a4', 'landscape')
            ->setOption(['isRemoteEnabled' => false, 'defaultFont' => 'DejaVu Sans', 'isFontSubsettingEnabled' => true])
            ->download($filter->namaFile('pdf'));
    }

    public function excel(Request $request): BinaryFileResponse|RedirectResponse
    {
        $filter = LaporanFilter::dari($request->query());
        if ($tolak = $this->tolakEkspor($filter)) {
            return $tolak;
        }

        $path = sys_get_temp_dir().DIRECTORY_SEPARATOR.'siperta-laporan-'.Str::random(20).'.xlsx';
        (new LaporanExcel($filter))->simpan($path);

        return response()->download($path, $filter->namaFile('xlsx'), [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /** Ekspor ditolak jika filter tidak valid atau hasilnya kosong (tombol di UI juga dinonaktifkan). */
    private function tolakEkspor(LaporanFilter $filter): ?RedirectResponse
    {
        if ($filter->errors->isNotEmpty()) {
            return redirect()->route('admin.laporan.index', request()->query())->withErrors($filter->errors);
        }

        if (! $filter->query()->exists()) {
            return redirect()->route('admin.laporan.index', $filter->toQuery())
                ->with('error', 'Tidak ada data pada filter yang dipilih, sehingga laporan tidak dapat diunduh.');
        }

        return null;
    }
}
