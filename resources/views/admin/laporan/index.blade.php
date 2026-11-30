@extends('layouts.admin')

{{-- UC-11. Acuan Figma: Admin Portal - FT UNJ · Laporan (2003:9969), Filter Cepat (2003:12164) --}}
@section('title', 'Laporan & Rekapitulasi')
@section('nav', 'laporan')
@section('breadcrumb', 'Laporan & Rekapitulasi')

@php
    use App\Support\LaporanFilter;

    $kosong = $ringkasan['total'] === 0;
    $q = $filter->toQuery();
    $field = 'h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-[13px] outline-none focus:border-admin-600 focus:ring-4 focus:ring-admin-100';
    $label = 'mb-1.5 block text-[11px] font-medium text-slate-500';
    $btnPdf = 'inline-flex items-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold';
    $cepat = [
        'Hari ini' => [today(), today()],
        'Minggu ini' => [today()->startOfWeek(), today()->endOfWeek()],
        'Bulan ini' => [today()->startOfMonth(), today()->endOfMonth()],
        'Bulan lalu' => [today()->subMonthNoOverflow()->startOfMonth(), today()->subMonthNoOverflow()->endOfMonth()],
        'Tahun ini' => [today()->startOfYear(), today()->endOfYear()],
    ];
    $tingkatOkupansi = $ringkasan['total'] > 0 ? collect($ringkasan['fasilitasTeratas'])->keys()->first() : null;
@endphp

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h1 class="text-[28px] leading-9 font-bold">Laporan &amp; Rekapitulasi Peminjaman</h1>
            <p class="text-[13px] text-slate-500">Unduh rekap data harian, bulanan, tahunan, dan laporan penggunaan fasilitas FT UNJ.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            @if ($kosong)
                <span class="{{ $btnPdf }} cursor-not-allowed bg-slate-200 text-slate-400" aria-disabled="true" title="Tidak ada data pada filter yang dipilih"><x-icon name="download" class="size-4" /> Download Laporan PDF</span>
                <span class="{{ $btnPdf }} cursor-not-allowed border border-slate-200 bg-white text-slate-300" aria-disabled="true" title="Tidak ada data pada filter yang dipilih"><x-icon name="file-chart" class="size-4" /> Export Excel</span>
            @else
                <a href="{{ route('admin.laporan.pdf', $q) }}" class="{{ $btnPdf }} bg-admin-600 text-white hover:bg-admin-700"><x-icon name="download" class="size-4" /> Download Laporan PDF</a>
                <a href="{{ route('admin.laporan.excel', $q) }}" class="{{ $btnPdf }} border border-slate-200 bg-white text-slate-700 hover:bg-slate-50"><x-icon name="file-chart" class="size-4" /> Export Excel</a>
            @endif
        </div>
    </div>

    {{-- ===== Filter ===== --}}
    <form method="GET" action="{{ route('admin.laporan.index') }}" class="mt-6 rounded-xl border border-slate-200 bg-white p-5" novalidate>
        <div class="grid gap-4 md:grid-cols-3 xl:grid-cols-[1fr_1fr_1fr_1fr_1.4fr_auto] xl:items-end">
            <div>
                <label for="dari" class="{{ $label }}">Dari tanggal</label>
                <input id="dari" name="dari" type="date" value="{{ request('dari', $filter->dari->toDateString()) }}" @class([$field, 'border-red-400' => $filterErrors->has('dari')])>
            </div>
            <div>
                <label for="sampai" class="{{ $label }}">Sampai tanggal</label>
                <input id="sampai" name="sampai" type="date" value="{{ request('sampai', $filter->sampai->toDateString()) }}" @class([$field, 'border-red-400' => $filterErrors->has('sampai')])>
            </div>
            <div>
                <label for="jenis" class="{{ $label }}">Kategori fasilitas</label>
                <select id="jenis" name="jenis" class="{{ $field }}">
                    <option value="">Semua kategori</option>
                    <option value="ruangan" @selected($filter->jenis === 'ruangan')>Ruangan</option>
                    <option value="alat" @selected($filter->jenis === 'alat')>Alat</option>
                </select>
            </div>
            <div>
                <label for="status" class="{{ $label }}">Status peminjaman</label>
                <select id="status" name="status" class="{{ $field }}">
                    <option value="">Semua status</option>
                    @foreach (LaporanFilter::STATUS as $key => $text)
                        <option value="{{ $key }}" @selected($filter->status === $key)>{{ $text }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="prodi" class="{{ $label }}">Prodi / Organisasi</label>
                <input id="prodi" name="prodi" type="search" list="opsi-prodi" value="{{ $filter->prodi }}" placeholder="Ketik atau pilih, mis. Teknik Elektro" autocomplete="off" class="{{ $field }}">
                <datalist id="opsi-prodi">
                    @foreach ($opsiProdi as $prodi)<option value="{{ $prodi }}"></option>@endforeach
                </datalist>
            </div>
            <div class="flex gap-2">
                <button type="submit" class="inline-flex h-10 items-center gap-2 rounded-lg bg-admin-600 px-4 text-[13px] font-semibold text-white hover:bg-admin-700"><x-icon name="search" class="size-4" /> Terapkan</button>
                <a href="{{ route('admin.laporan.index') }}" class="inline-flex h-10 items-center rounded-lg border border-slate-200 px-3 text-[13px] font-medium text-admin-600 hover:bg-slate-50">Reset</a>
            </div>
        </div>

        <div class="mt-4 flex flex-wrap items-center gap-2 text-xs">
            <span class="text-slate-500">Periode cepat:</span>
            @foreach ($cepat as $text => [$a, $b])
                @php $aktif = $filter->dari->isSameDay($a) && $filter->sampai->isSameDay($b->copy()->startOfDay()); @endphp
                <a href="{{ route('admin.laporan.index', [...$q, 'dari' => $a->toDateString(), 'sampai' => $b->toDateString()]) }}"
                   @class(['rounded-full border px-3 py-1', 'border-admin-600 bg-admin-600 font-semibold text-white' => $aktif, 'border-slate-200 text-slate-600 hover:bg-slate-50' => ! $aktif])>{{ $text }}</a>
            @endforeach
        </div>

        @if ($filterErrors->any())
            <div class="mt-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <x-icon name="circle-alert" class="mt-0.5 size-4 shrink-0" />
                <div>
                    @foreach ($filterErrors->all() as $e)<p>{{ $e }}</p>@endforeach
                    <p class="mt-0.5 text-xs text-red-600">Filter yang tidak valid diabaikan; data di bawah memakai nilai default.</p>
                </div>
            </div>
        @endif
    </form>

    <p class="mt-4 text-[13px] text-slate-500">Periode aktif: <strong class="text-slate-900">{{ $filter->labelPeriode() }}</strong></p>

    @if ($kosong)
        <div class="mt-4 flex flex-col items-center rounded-xl border border-slate-200 bg-white px-6 py-16 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-icon name="inbox" class="size-6" /></span>
            <p class="mt-3 text-base font-semibold">Tidak ada data pada filter yang dipilih</p>
            <p class="mt-1 text-sm text-slate-500">Ubah rentang tanggal, kategori, status, atau prodi/organisasi. Tombol Download PDF dan Export Excel dinonaktifkan.</p>
        </div>
    @else
        {{-- ===== Ringkasan ===== --}}
        <div class="mt-4 grid gap-4 md:grid-cols-3">
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-start justify-between"><p class="text-xs text-slate-600">Total Keseluruhan Peminjaman</p><x-icon name="calendar-days" class="size-5 text-admin-600" /></div>
                <p class="mt-3 text-[32px] leading-none font-bold" data-ringkasan="total">{{ $ringkasan['total'] }} <span class="text-sm font-normal text-slate-500">transaksi</span></p>
                <p class="mt-3 text-xs text-slate-500">{{ $ringkasan['ruangan'] }} ruangan · {{ $ringkasan['alat'] }} alat · {{ $ringkasan['menunggu'] }} menunggu</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-start justify-between"><p class="text-xs text-slate-600">Fasilitas Paling Sering Dipinjam</p><x-icon name="building" class="size-5 text-emerald-600" /></div>
                <p class="mt-3 truncate text-xl font-bold">{{ $tingkatOkupansi ?? '-' }}</p>
                <p class="mt-3 text-xs text-slate-500">{{ $tingkatOkupansi ? $ringkasan['fasilitasTeratas'][$tingkatOkupansi].' kali dipinjam pada periode ini' : '' }}</p>
            </div>
            <div class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-start justify-between"><p class="text-xs text-slate-600">Kendala Alat</p><x-icon name="wrench" class="size-5 text-amber-600" /></div>
                <p class="mt-3 text-[32px] leading-none font-bold">{{ $ringkasan['bermasalah'] }} <span class="text-sm font-normal text-slate-500">kasus</span></p>
                <p class="mt-3 text-xs text-amber-700">{{ $ringkasan['terlambat'] }} terlambat dikembalikan</p>
            </div>
        </div>

        <div class="mt-4 grid gap-4 xl:grid-cols-[1fr_1.2fr]">
            {{-- Status persetujuan --}}
            <section class="rounded-xl border border-slate-200 bg-white p-5">
                <div class="flex items-center justify-between"><h2 class="text-[15px] font-semibold">Status Persetujuan</h2><span class="text-[11px] text-slate-500">{{ $ringkasan['lolos'] + $ringkasan['ditolak'] }} sudah diputuskan</span></div>
                <div class="mt-4 flex h-2.5 overflow-hidden rounded-full bg-slate-100">
                    <div class="bg-emerald-600" style="width: {{ $ringkasan['persenLolos'] }}%"></div>
                    <div class="bg-orange-500" style="width: {{ $ringkasan['persenDitolak'] }}%"></div>
                </div>
                <div class="mt-4 grid grid-cols-2 gap-4">
                    <div><p class="text-2xl font-bold">{{ $ringkasan['lolos'] }} <span class="text-xs font-medium text-emerald-600">{{ number_format($ringkasan['persenLolos'], 1, ',', '.') }}%</span></p><p class="flex items-center gap-1.5 text-xs text-slate-500"><span class="size-1.5 rounded-full bg-emerald-600"></span>Disetujui (termasuk selesai)</p></div>
                    <div><p class="text-2xl font-bold">{{ $ringkasan['ditolak'] }} <span class="text-xs font-medium text-orange-600">{{ number_format($ringkasan['persenDitolak'], 1, ',', '.') }}%</span></p><p class="flex items-center gap-1.5 text-xs text-slate-500"><span class="size-1.5 rounded-full bg-orange-500"></span>Ditolak</p></div>
                </div>
                <ul class="mt-4 grid grid-cols-2 gap-x-4 gap-y-1.5 border-t border-slate-100 pt-4 text-xs">
                    @foreach ($ringkasan['perStatus'] as $status => $jumlah)
                        <li class="flex justify-between"><span class="text-slate-500">{{ $status }}</span><span class="font-semibold">{{ $jumlah }}</span></li>
                    @endforeach
                </ul>
            </section>

            {{-- Rekap per unit --}}
            <section class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                <div class="flex items-center gap-2 px-5 pt-5 pb-3"><h2 class="text-[15px] font-semibold">Rekapitulasi per Prodi / Organisasi</h2><span class="rounded-md bg-slate-100 px-2 py-0.5 text-[10px] text-slate-500">{{ count($ringkasan['perUnit']) }} unit</span></div>
                <div class="max-h-72 overflow-auto">
                    <table class="w-full text-left text-xs">
                        <thead class="sticky top-0 bg-slate-50 text-[10px] tracking-wide text-slate-500 uppercase">
                            <tr><th class="px-5 py-2 font-medium">Prodi / Organisasi</th><th class="px-3 py-2 font-medium">Frekuensi</th><th class="px-3 py-2 font-medium">Fasilitas teratas</th><th class="px-3 py-2 font-medium">Disetujui</th><th class="px-3 py-2 font-medium">Ditolak</th></tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @foreach ($ringkasan['perUnit'] as $u)
                                <tr>
                                    <td class="px-5 py-2.5 font-medium">{{ $u['unit'] }}</td>
                                    <td class="px-3 py-2.5">{{ $u['total'] }}</td>
                                    <td class="px-3 py-2.5 text-slate-500">{{ $u['fasilitas'] }}</td>
                                    <td class="px-3 py-2.5"><span class="rounded bg-emerald-50 px-1.5 py-0.5 font-semibold text-emerald-700">✓ {{ $u['disetujui'] }}</span></td>
                                    <td class="px-3 py-2.5"><span class="rounded bg-orange-50 px-1.5 py-0.5 font-semibold text-orange-700">✕ {{ $u['ditolak'] }}</span></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>
        </div>

        {{-- ===== Tabel transaksi ===== --}}
        <section class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="flex items-center justify-between px-5 pt-5 pb-3">
                <h2 class="text-[15px] font-semibold">Daftar Transaksi</h2>
                <span class="text-xs text-slate-500">{{ $items->total() }} transaksi</span>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full min-w-[1100px] text-left text-xs">
                    <thead class="border-y border-slate-200 bg-slate-50 text-[11px] text-slate-500">
                        <tr>
                            <th class="px-5 py-2.5 font-medium">Kode</th>
                            <th class="px-3 py-2.5 font-medium">Tanggal &amp; Waktu</th>
                            <th class="px-3 py-2.5 font-medium">Fasilitas</th>
                            <th class="px-3 py-2.5 font-medium">Peminjam</th>
                            <th class="px-3 py-2.5 font-medium">Kategori Kegiatan</th>
                            <th class="px-3 py-2.5 font-medium">Keperluan</th>
                            <th class="px-3 py-2.5 font-medium">Status</th>
                            <th class="px-3 py-2.5 font-medium">Verifikator</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach ($items as $p)
                            <tr class="align-top hover:bg-slate-50/60">
                                <td class="px-5 py-3"><a href="{{ route('admin.verifikasi.show', $p) }}" class="font-semibold text-admin-600 hover:underline">{{ $p->kode_booking }}</a></td>
                                <td class="px-3 py-3 text-slate-600">{{ $p->labelJadwal() }}</td>
                                <td class="px-3 py-3"><p class="font-medium">{{ $p->namaFasilitas() }}</p><p class="text-[10px] text-slate-400">{{ $p->isAlat() ? 'Alat' : 'Ruangan' }} · {{ $p->lokasiFasilitas() }}</p></td>
                                <td class="px-3 py-3"><p class="font-medium">{{ $p->user?->nama }}</p><p class="text-[10px] text-slate-400">{{ $p->user?->nim_nip }} · {{ $p->user?->prodi_organisasi ?? '-' }}</p></td>
                                <td class="px-3 py-3"><x-kategori-badge :peminjaman="$p" /></td>
                                <td class="max-w-[220px] px-3 py-3 text-slate-600"><span class="line-clamp-2" title="{{ $p->keperluan }}">{{ $p->keperluan }}</span></td>
                                <td class="px-3 py-3">
                                    <x-status-badge :status="$p->status" class="text-[11px]" />
                                    @if ($p->is_terlambat)<span class="mt-1 block text-[10px] font-semibold text-red-600">Terlambat</span>@endif
                                </td>
                                <td class="px-3 py-3 text-slate-600">{{ $p->verifikator?->nama ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="flex flex-wrap items-center justify-between gap-3 border-t border-slate-100 px-5 py-3">
                <p class="text-[11px] text-slate-500">Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} transaksi</p>
                {{ $items->onEachSide(1)->links('partials.pagination') }}
            </div>
        </section>
    @endif
@endsection
