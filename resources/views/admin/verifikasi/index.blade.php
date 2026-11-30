@extends('layouts.admin')

{{-- UC-07. Acuan Figma: verifikasi 1 / verifikasi (2003:8594 / 2003:8764) --}}
@section('title', 'Verifikasi Peminjaman')
@section('nav', 'verifikasi')
@section('breadcrumb', 'Verifikasi & Approval Peminjaman')

@php
    use App\Http\Controllers\Admin\VerifikasiController;
    use App\Models\Peminjaman;

    $q = fn (array $extra) => route('admin.verifikasi.index', array_filter([
        'status' => $status, 'jenis' => $jenis, 'q' => $term, ...$extra,
    ], fn ($v) => $v !== null && $v !== ''));
    $tab = 'rounded-lg border px-4 py-2 text-sm transition';
    $on = 'border-admin-600 bg-admin-600 font-semibold text-white';
    $off = 'border-slate-200 bg-white font-medium text-slate-600 hover:bg-slate-50';
@endphp

@section('content')
    <div class="flex flex-col gap-1">
        <h1 class="text-[28px] leading-9 font-bold">Verifikasi &amp; Approval Peminjaman</h1>
        <p class="text-[13px] text-slate-500">Kelola dan verifikasi surat permohonan peminjaman ruangan/alat dari mahasiswa.</p>
    </div>

    {{-- Statistik --}}
    <div class="mt-6 grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach ([
            ['clock', 'text-amber-500', $stat['menunggu'], 'Menunggu Verifikasi', 'Butuh Tindakan', 'bg-amber-50 text-amber-700', ['status' => 'menunggu']],
            ['circle-check', 'text-emerald-500', $stat['disetujuiBulanIni'], 'Disetujui Bulan Ini', now()->translatedFormat('F Y'), 'bg-emerald-50 text-emerald-700', ['status' => 'disetujui']],
            ['circle-x', 'text-red-500', $stat['ditolakBulanIni'], 'Ditolak Bulan Ini', now()->translatedFormat('F Y'), 'bg-red-50 text-red-700', ['status' => 'ditolak']],
            ['building', 'text-admin-600', $stat['ruanganTerpakai'].' / '.$stat['totalRuangan'], 'Ruangan Terpakai Hari Ini', 'Disetujui & Dipinjam', 'bg-admin-50 text-admin-700', ['jenis' => 'ruangan']],
        ] as [$icon, $iconTone, $nilai, $label, $badge, $badgeTone, $filter])
            <a href="{{ route('admin.verifikasi.index', $filter) }}" class="rounded-xl border border-slate-200 bg-white p-5 transition hover:border-admin-200">
                <div class="flex items-start justify-between gap-2">
                    <x-icon :name="$icon" class="size-6 {{ $iconTone }}" />
                    <span class="rounded-md px-2 py-1 text-[11px] font-semibold {{ $badgeTone }}">{{ $badge }}</span>
                </div>
                <p class="mt-4 text-[32px] leading-none font-bold">{{ $nilai }}</p>
                <p class="mt-2 text-sm text-slate-600">{{ $label }}</p>
            </a>
        @endforeach
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
        {{-- Toolbar --}}
        <div class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between">
            <div class="flex flex-wrap gap-2">
                <a href="{{ $q(['jenis' => null]) }}" @class([$tab, $on => ! $jenis, $off => $jenis])>Semua ({{ $perStatus->sum() }})</a>
                <a href="{{ $q(['jenis' => 'ruangan']) }}" @class([$tab, $on => $jenis === 'ruangan', $off => $jenis !== 'ruangan'])>Peminjaman Ruangan</a>
                <a href="{{ $q(['jenis' => 'alat']) }}" @class([$tab, $on => $jenis === 'alat' && $status !== 'disetujui', $off => ! ($jenis === 'alat' && $status !== 'disetujui')])>Peminjaman Alat</a>
                @php $siap = $jenis === 'alat' && $status === 'disetujui'; @endphp
                <a href="{{ route('admin.verifikasi.index', array_filter(['jenis' => 'alat', 'status' => 'disetujui', 'q' => $term])) }}"
                   @class([$tab, 'inline-flex items-center gap-2', $on => $siap, $off => ! $siap])>
                    <x-icon name="hand" class="size-4" /> Alat Siap Diambil
                    <span @class(['rounded-md px-1.5 text-xs font-semibold', 'bg-white/20' => $siap, 'bg-admin-50 text-admin-600' => ! $siap])>{{ $stat['siapDiambil'] }}</span>
                </a>
            </div>
            <form method="GET" action="{{ route('admin.verifikasi.index') }}" class="flex flex-wrap gap-2" role="search">
                @if ($jenis) <input type="hidden" name="jenis" value="{{ $jenis }}"> @endif
                <select name="status" aria-label="Filter status" onchange="this.form.submit()"
                        class="h-10 rounded-lg border border-slate-200 bg-white px-3 text-[13px] outline-none focus:border-admin-600">
                    <option value="">Semua status</option>
                    @foreach (VerifikasiController::FILTER_STATUS as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }} ({{ (int) $perStatus->get($label, 0) }})</option>
                    @endforeach
                </select>
                <div class="relative">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="q" value="{{ $term }}" placeholder="Cari kode, kegiatan, NIM, ruangan..." aria-label="Cari pengajuan"
                           class="h-10 w-72 rounded-lg border border-slate-200 bg-white pr-3 pl-9 text-[13px] outline-none focus:border-admin-600 focus:ring-4 focus:ring-admin-100">
                </div>
                <button class="h-10 rounded-lg border border-slate-200 px-4 text-[13px] font-medium hover:bg-slate-50">Cari</button>
            </form>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[980px] text-left text-[13px]">
                <thead class="border-y border-slate-200 bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Peminjam</th>
                        <th class="px-5 py-3 font-medium">Ruangan / Alat</th>
                        <th class="px-5 py-3 font-medium">Jadwal</th>
                        <th class="px-5 py-3 font-medium">Kegiatan</th>
                        <th class="px-5 py-3 font-medium">Status</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $p)
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <p class="font-medium">{{ $p->user?->nama }} - {{ $p->user?->nim_nip }}</p>
                                <p class="text-[11px] text-slate-400">{{ $p->kode_booking }} · {{ $p->user?->prodi_organisasi ?? 'Tanpa prodi' }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium">{{ $p->namaFasilitas() }}</p>
                                <p class="text-[11px] text-slate-400">{{ $p->isAlat() ? 'Alat' : 'Ruangan' }} · {{ $p->lokasiFasilitas() }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $p->labelJadwal() }}</td>
                            <td class="max-w-[230px] px-5 py-3.5">
                                <p class="truncate text-slate-600" title="{{ $p->keperluan }}">{{ $p->keperluan }}</p>
                                <x-kategori-badge :peminjaman="$p" class="mt-1" />
                            </td>
                            <td class="px-5 py-3.5">
                                <x-status-badge :status="$p->status" />
                                @if ($p->isOtomatis())
                                    <span class="mt-1 block text-[10px] font-semibold text-slate-500" title="Disetujui Otomatis oleh Sistem">Otomatis oleh sistem</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">
                                <div class="flex items-center justify-end gap-2">
                                    <x-surat-izin :peminjaman="$p" />
                                    @if ($p->isAlat() && $p->status === Peminjaman::STATUS_DISETUJUI)
                                        <form method="POST" action="{{ route('admin.verifikasi.serahkan', $p) }}">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1.5 rounded-md bg-admin-600 px-3 py-1.5 text-xs font-semibold whitespace-nowrap text-white hover:bg-admin-700">
                                                <x-icon name="hand" class="size-3.5" /> Serahkan Alat
                                            </button>
                                        </form>
                                    @endif
                                    <a href="{{ route('admin.verifikasi.show', $p) }}"
                                       @class([
                                           'inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-semibold',
                                           'bg-admin-600 text-white hover:bg-admin-700' => $p->status === Peminjaman::STATUS_MENUNGGU,
                                           'border border-slate-200 text-slate-700 hover:bg-slate-50' => $p->status !== Peminjaman::STATUS_MENUNGGU,
                                       ])>
                                        {{ $p->status === Peminjaman::STATUS_MENUNGGU ? 'Verifikasi' : 'Detail' }}
                                    </a>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-16 text-center">
                                <p class="text-sm font-semibold">Tidak ada pengajuan</p>
                                <p class="mt-1 text-[13px] text-slate-500">{{ $term !== '' ? "Tidak ada hasil untuk \"{$term}\"." : 'Belum ada pengajuan dengan filter ini.' }}</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="flex items-center justify-between border-t border-slate-100 px-5 py-3">
                <p class="text-xs text-slate-500">Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} pengajuan</p>
                {{ $items->onEachSide(1)->links('partials.pagination') }}
            </div>
        @endif
    </div>
@endsection
