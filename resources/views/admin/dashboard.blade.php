@extends('layouts.admin')

{{-- Acuan Figma: Admin Portal - FT UNJ (2003:8961 dengan grafik, 2003:9290 jadwal hari ini) --}}
@section('title', 'Overview')
@section('nav', 'overview')
@section('breadcrumb', 'Overview')

@php
    use App\Http\Controllers\Admin\DashboardController;
    use App\Models\Peminjaman;

    $warnaBar = ['bg-admin-600', 'bg-admin-600', 'bg-cyan-500', 'bg-cyan-400', 'bg-cyan-300'];
    $avatarTone = ['bg-admin-50 text-admin-600', 'bg-emerald-50 text-emerald-600', 'bg-amber-50 text-amber-600', 'bg-violet-50 text-violet-600'];
@endphp

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h1 class="text-[28px] leading-9 font-bold">Overview &amp; Statistik Peminjaman</h1>
            <p class="text-[13px] text-slate-500">Ringkasan aktivitas peminjaman ruangan dan peralatan praktikum FT UNJ.</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.verifikasi.index', ['status' => 'menunggu']) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 bg-white px-4 py-2.5 text-sm font-medium hover:bg-slate-50">
                <x-icon name="clipboard-check" class="size-4" /> Verifikasi
                @if ($kartu['menunggu'] > 0)<span class="rounded-md bg-amber-50 px-1.5 text-xs font-semibold text-amber-600">{{ $kartu['menunggu'] }}</span>@endif
            </a>
            <a href="{{ route('admin.laporan.index') }}" class="inline-flex items-center gap-2 rounded-lg bg-admin-600 px-4 py-2.5 text-sm font-semibold text-white hover:bg-admin-700">
                <x-icon name="file-chart" class="size-4" /> Laporan
            </a>
        </div>
    </div>

    {{-- ===== 4 kartu metrik ===== --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-start justify-between"><p class="text-xs text-slate-600">Total Peminjaman Bulan Ini</p><x-icon name="circle-check" class="size-5 text-emerald-500" /></div>
            <p class="mt-3 text-[28px] leading-none font-bold" data-metrik="total">{{ $kartu['total'] }}</p>
            <p class="mt-3 flex items-center gap-2 text-[11px] text-slate-500">
                @if ($kartu['perubahan'] !== null)
                    <span @class(['rounded px-1.5 py-0.5 font-semibold', 'bg-emerald-50 text-emerald-600' => $kartu['perubahan'] >= 0, 'bg-red-50 text-red-600' => $kartu['perubahan'] < 0])>
                        {{ $kartu['perubahan'] >= 0 ? '↗' : '↘' }} {{ number_format(abs($kartu['perubahan']), 1, ',', '.') }}%
                    </span> dari bulan lalu
                @else
                    <span class="rounded bg-slate-100 px-1.5 py-0.5 font-semibold text-slate-500">Baru</span> belum ada data bulan lalu
                @endif
            </p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-start justify-between"><p class="text-xs text-slate-600">Ruangan Aktif Terpakai Hari Ini</p><x-icon name="building" class="size-5 text-admin-600" /></div>
            <p class="mt-3 text-[28px] leading-none font-bold" data-metrik="ruangan">{{ $kartu['ruanganTerpakai'] }} / {{ $kartu['ruanganTotal'] }}</p>
            <p class="mt-3 text-[11px] text-slate-500"><span class="rounded bg-admin-50 px-1.5 py-0.5 font-semibold text-admin-600">{{ $kartu['ruanganPersen'] }}% okupansi</span> {{ $kartu['ruanganTotal'] - $kartu['ruanganTerpakai'] }} ruangan tersedia</p>
        </div>
        <div class="rounded-xl border border-slate-200 bg-white p-4">
            <div class="flex items-start justify-between"><p class="text-xs text-slate-600">Alat Sedang Dipinjam</p><x-icon name="monitor" class="size-5 text-cyan-500" /></div>
            <p class="mt-3 text-[28px] leading-none font-bold" data-metrik="alat">{{ $kartu['alatDipinjam'] }} / {{ $kartu['alatTotal'] }}</p>
            <p class="mt-3 text-[11px] text-slate-500"><span class="rounded bg-cyan-50 px-1.5 py-0.5 font-semibold text-cyan-700">{{ $kartu['alatPersen'] }}% terpakai</span> {{ $kartu['alatTersedia'] }} unit tersedia</p>
        </div>
        <a href="{{ route('admin.verifikasi.index', ['status' => 'menunggu']) }}" class="rounded-xl border border-slate-200 bg-white p-4 hover:border-amber-200">
            <div class="flex items-start justify-between"><p class="text-xs text-slate-600">Menunggu Verifikasi</p><x-icon name="clock" class="size-5 text-amber-500" /></div>
            <p class="mt-3 text-[28px] leading-none font-bold" data-metrik="menunggu">{{ $kartu['menunggu'] }}</p>
            <p class="mt-3 text-[11px] text-slate-500"><span class="rounded bg-amber-50 px-1.5 py-0.5 font-semibold text-amber-700">{{ $kartu['menunggu'] > 0 ? 'Butuh Tindakan' : 'Semua beres' }}</span> {{ $kartu['menungguHariIni'] }} pengajuan baru hari ini</p>
        </a>
    </div>

    {{-- ===== Grafik & fasilitas teratas ===== --}}
    <div class="mt-5 grid gap-5 xl:grid-cols-[1.45fr_1fr]">
        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-[15px] font-semibold">Tren Peminjaman {{ DashboardController::TREN[$tren] }}</h2>
                    <p class="mt-0.5 text-[11px] text-slate-500">{{ $grafik['keterangan'] }}</p>
                </div>
                <div class="flex gap-1 rounded-lg border border-slate-200 bg-slate-50 p-1" role="tablist" aria-label="Periode grafik">
                    @foreach (DashboardController::TREN as $key => $label)
                        <a href="{{ route('admin.dashboard', ['tren' => $key]) }}" role="tab" aria-selected="{{ $tren === $key ? 'true' : 'false' }}"
                           @class(['rounded-md px-3 py-1 text-xs font-medium', 'bg-white text-admin-600 shadow-sm' => $tren === $key, 'text-slate-500 hover:text-slate-900' => $tren !== $key])>{{ $label }}</a>
                    @endforeach
                </div>
            </div>
            @if ($grafik['total'] > 0)
                <div class="relative mt-4 h-64">
                    <canvas data-chart="data-tren" role="img" aria-label="Grafik tren peminjaman ruangan dan alat"></canvas>
                </div>
                <script type="application/json" id="data-tren">@json(['labels' => $grafik['labels'], 'ruangan' => $grafik['ruangan'], 'alat' => $grafik['alat']])</script>
                {{-- Alternatif teks untuk pembaca layar / tanpa JavaScript --}}
                <table class="sr-only">
                    <caption>Data tren peminjaman</caption>
                    <tr><th>Periode</th><th>Ruangan</th><th>Alat</th></tr>
                    @foreach ($grafik['labels'] as $i => $l)<tr><td>{{ $l }}</td><td>{{ $grafik['ruangan'][$i] }}</td><td>{{ $grafik['alat'][$i] }}</td></tr>@endforeach
                </table>
            @else
                <div class="mt-4 flex h-64 flex-col items-center justify-center rounded-lg bg-slate-50 text-center">
                    <x-icon name="file-chart" class="size-8 text-slate-300" />
                    <p class="mt-2 text-sm font-medium text-slate-600">Belum ada peminjaman pada periode ini</p>
                </div>
            @endif
        </section>

        <section class="rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-[15px] font-semibold">Fasilitas Paling Sering Dipinjam</h2>
            <p class="mt-0.5 text-[11px] text-slate-500">Berdasarkan peminjaman bulan {{ today()->translatedFormat('F Y') }}</p>
            <ul class="mt-5 space-y-4">
                @forelse ($teratas as $i => $f)
                    <li>
                        <div class="flex items-center justify-between gap-3 text-xs">
                            <span class="truncate">{{ $f['nama'] }} <span class="text-slate-400">· {{ $f['jenis'] === 'alat' ? 'Alat' : 'Ruangan' }}</span></span>
                            <span class="shrink-0 font-semibold">{{ $f['total'] }}× · {{ $f['persen'] }}%</span>
                        </div>
                        <div class="mt-1.5 h-1.5 overflow-hidden rounded-full bg-slate-100">
                            <div class="h-full rounded-full {{ $warnaBar[$i] ?? 'bg-cyan-300' }}" style="width: {{ max($f['persen'], 2) }}%"></div>
                        </div>
                    </li>
                @empty
                    <li class="py-10 text-center text-sm text-slate-400">Belum ada data bulan ini.</li>
                @endforelse
            </ul>
        </section>
    </div>

    {{-- ===== Jadwal hari ini ===== --}}
    <section class="mt-5 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-start justify-between gap-3 px-5 pt-5 pb-4">
            <div>
                <h2 class="flex items-center gap-2 text-[15px] font-semibold">Jadwal Penggunaan Hari Ini
                    <span class="rounded-md bg-admin-50 px-2 py-0.5 text-[10px] font-medium text-admin-600">{{ $jadwal->count() }} peminjaman</span></h2>
                <p class="mt-0.5 text-[11px] text-slate-500">{{ today()->translatedFormat('l, d F Y') }}</p>
            </div>
            <a href="{{ route('admin.kalender.index', ['view' => 'hari']) }}" class="inline-flex items-center gap-1.5 text-xs font-semibold text-admin-600 hover:underline">Lihat semua jadwal <x-icon name="arrow-right" class="size-3.5" /></a>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full min-w-[860px] text-left text-xs">
                <thead class="bg-slate-50 text-[11px] text-slate-500">
                    <tr>
                        <th class="px-5 py-2.5 font-medium">Peminjam</th>
                        <th class="px-5 py-2.5 font-medium">Fasilitas</th>
                        <th class="px-5 py-2.5 font-medium">Waktu</th>
                        <th class="px-5 py-2.5 font-medium">Status</th>
                        <th class="px-5 py-2.5 font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($jadwal as $p)
                        @php $inisial = collect(preg_split('/\s+/', trim($p->user?->nama ?? '?')))->filter()->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode(''); @endphp
                        <tr>
                            <td class="px-5 py-3">
                                <div class="flex items-center gap-3">
                                    <span class="flex size-[26px] shrink-0 items-center justify-center rounded-full text-[10px] font-bold {{ $avatarTone[$p->user_id % 4] }}">{{ $inisial }}</span>
                                    <div><p class="font-medium">{{ $p->user?->nama }}</p><p class="text-[10px] text-slate-400">{{ $p->user?->nim_nip }} · {{ $p->user?->prodi_organisasi }}</p></div>
                                </div>
                            </td>
                            <td class="px-5 py-3"><p class="font-medium">{{ $p->namaFasilitas() }}</p><p class="text-[10px] text-slate-400">{{ $p->isAlat() ? 'Peralatan' : 'Ruangan' }} · {{ $p->lokasiFasilitas() }}</p></td>
                            <td class="px-5 py-3 text-slate-600">{{ $p->isAlat() ? 'Seharian' : substr($p->jam_mulai, 0, 5).' – '.substr($p->jam_selesai, 0, 5).' WIB' }}</td>
                            <td class="px-5 py-3"><x-status-badge :status="$p->status" class="text-[11px]" /></td>
                            <td class="px-5 py-3"><a href="{{ route('admin.verifikasi.show', $p) }}" class="rounded-md border border-slate-200 px-3 py-1.5 text-[11px] font-medium hover:bg-slate-50">Detail</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="px-5 py-12 text-center text-sm text-slate-400">Tidak ada jadwal penggunaan hari ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
@endsection
