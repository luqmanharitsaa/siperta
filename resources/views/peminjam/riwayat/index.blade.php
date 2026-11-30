@extends('layouts.peminjam')

{{-- UC-06. Acuan Figma: STATUS PEMINJAMAN (2003:7742 / 7911 / 8031 / 8180), Detail Penolakan (2003:11855), menunggu verif (2003:11877) --}}
@section('title', 'Status Peminjaman')
@section('nav', 'status')

@php
    use App\Http\Controllers\Peminjam\RiwayatController;
    use App\Models\Peminjaman;

    $chip = 'rounded-full border px-3.5 py-1.5 text-sm transition';
    $on = 'border-slate-900 bg-slate-900 font-semibold text-white';
    $off = 'border-slate-200 bg-white text-slate-600 hover:bg-slate-50';
    $link = fn (?string $s) => route('riwayat.index', array_filter(['status' => $s, 'q' => $term]));
@endphp

@section('content')
    <div class="mx-auto max-w-[1440px] px-5 py-8 sm:px-8">
        <div class="flex flex-wrap items-start justify-between gap-4">
            <div>
                <h1 class="text-2xl font-bold sm:text-[28px]">Status &amp; Riwayat Peminjaman Saya</h1>
                <p class="mt-1 text-sm text-slate-500">Pantau proses verifikasi surat dan unduh E-Tiket peminjaman yang disetujui.</p>
            </div>
            <a href="{{ route('peminjaman.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-4 py-2.5 text-sm font-semibold text-white hover:bg-brand-600">
                <x-icon name="plus" class="size-4" /> Ajukan Peminjaman Baru
            </a>
        </div>

        {{-- Ringkasan --}}
        <div class="mt-6 grid gap-4 md:grid-cols-3">
            @foreach ([
                ['clipboard-list', 'bg-admin-50 text-admin-600', 'Total Pengajuan', $stat['total'].' Peminjaman', null],
                ['clock', 'bg-amber-50 text-amber-600', 'Menunggu Verifikasi', $stat['menunggu'].' Pengajuan', 'menunggu'],
                ['circle-check', 'bg-emerald-50 text-emerald-600', 'Disetujui & Aktif', $stat['aktif'].' Pengajuan', 'disetujui'],
            ] as [$icon, $tone, $label, $nilai, $filter])
                <a href="{{ $link($filter) }}" class="rounded-xl border border-slate-200 bg-white p-5 hover:border-brand-200">
                    <p class="flex items-center gap-3 text-sm text-slate-600">
                        <span class="flex size-10 items-center justify-center rounded-lg {{ $tone }}"><x-icon :name="$icon" class="size-5" /></span>{{ $label }}
                    </p>
                    <p class="mt-4 text-[28px] leading-none font-bold">{{ $nilai }}</p>
                </a>
            @endforeach
        </div>

        <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
            <div class="flex flex-col gap-4 p-5 lg:flex-row lg:items-center lg:justify-between">
                <div class="flex flex-wrap gap-2">
                    <a href="{{ $link(null) }}" @class([$chip, $on => ! $status, $off => $status])>Semua Status</a>
                    @foreach (RiwayatController::FILTER as $key => [$label])
                        <a href="{{ $link($key) }}" @class([$chip, $on => $status === $key, $off => $status !== $key])>{{ $label }}</a>
                    @endforeach
                </div>
                <form method="GET" action="{{ route('riwayat.index') }}" role="search" class="relative lg:w-80">
                    @if ($status) <input type="hidden" name="status" value="{{ $status }}"> @endif
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="q" value="{{ $term }}" placeholder="Cari nama ruangan / alat / kode..." aria-label="Cari riwayat"
                           class="h-10 w-full rounded-lg border border-slate-200 bg-slate-50 pr-3 pl-9 text-sm outline-none focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-100">
                </form>
            </div>

            <div class="overflow-x-auto">
                <table class="w-full min-w-[960px] text-left text-sm">
                    <thead class="border-y border-slate-200 bg-slate-50 text-xs text-slate-600">
                        <tr>
                            <th class="px-5 py-3 font-medium">ID Peminjaman</th>
                            <th class="px-5 py-3 font-medium">Fasilitas / Ruangan</th>
                            <th class="px-5 py-3 font-medium">Tanggal &amp; Waktu</th>
                            <th class="px-5 py-3 font-medium">Nama Kegiatan</th>
                            <th class="px-5 py-3 font-medium">Status</th>
                            <th class="px-5 py-3 font-medium">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse ($items as $p)
                            <tr class="align-top">
                                <td class="px-5 py-4 font-semibold">{{ $p->kode_booking }}</td>
                                <td class="px-5 py-4">
                                    {{ $p->namaFasilitas() }}
                                    <span class="block text-xs text-slate-500">{{ $p->lokasiFasilitas() }}</span>
                                </td>
                                <td class="px-5 py-4 text-slate-500">{{ $p->labelJadwal() }}</td>
                                <td class="max-w-[260px] px-5 py-4">
                                    <span class="line-clamp-2">{{ $p->keperluan }}</span>
                                    <x-kategori-badge :peminjaman="$p" class="mt-1" />
                                    @if ($p->status === Peminjaman::STATUS_DITOLAK && $p->alasan_penolakan)
                                        <span class="mt-2 block rounded-md bg-red-50 px-2.5 py-1.5 text-xs text-red-700"><strong>Alasan ditolak:</strong> {{ $p->alasan_penolakan }}</span>
                                    @endif
                                    @if ($p->catatan_pengembalian && $p->status === Peminjaman::STATUS_BERMASALAH)
                                        <span class="mt-2 block rounded-md bg-rose-50 px-2.5 py-1.5 text-xs text-rose-800"><strong>Catatan:</strong> {{ $p->catatan_pengembalian }}</span>
                                    @endif
                                </td>
                                <td class="px-5 py-4">
                                    <x-status-badge :status="$p->status" />
                                    @if ($p->isOtomatis() && $p->status === Peminjaman::STATUS_DISETUJUI) <span class="mt-1 block text-[11px] font-medium text-emerald-700">Disetujui Otomatis oleh Sistem</span> @endif
                                    @if ($p->is_terlambat) <span class="mt-1 block text-[11px] font-semibold text-red-600">Terlambat dikembalikan</span> @endif
                                </td>
                                <td class="px-5 py-4">
                                    @switch($p->status)
                                        @case(Peminjaman::STATUS_DISETUJUI)
                                            <a href="{{ route('riwayat.etiket', $p) }}" class="inline-flex items-center gap-2 rounded-lg bg-emerald-500 px-3 py-2 text-xs font-semibold text-white hover:bg-emerald-600">
                                                <x-icon name="download" class="size-4" /> Cetak E-Tiket PDF
                                            </a>
                                            @break
                                        @case(Peminjaman::STATUS_DITOLAK)
                                            <button type="button" data-dialog-open="detail-{{ $p->id }}" class="text-xs font-semibold text-red-600 underline underline-offset-2">Lihat Alasan Penolakan</button>
                                            @break
                                        @default
                                            <button type="button" data-dialog-open="detail-{{ $p->id }}" class="text-xs font-semibold text-slate-700 underline underline-offset-2">Lihat Detail</button>
                                    @endswitch
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="px-5 py-16 text-center">
                                    <p class="text-sm font-semibold">Belum ada peminjaman</p>
                                    <p class="mt-1 text-sm text-slate-500">{{ $status || $term !== '' ? 'Tidak ada data dengan filter ini.' : 'Ajukan peminjaman ruangan atau alat pertama Anda.' }}</p>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($items->hasPages())
                <div class="flex justify-end border-t border-slate-100 px-5 py-3">{{ $items->onEachSide(1)->links('partials.pagination', ['accent' => 'brand']) }}</div>
            @endif
        </div>
    </div>

    {{-- Dialog detail per transaksi (Figma 2003:11877 menunggu, 2003:11855 ditolak) --}}
    @foreach ($items as $p)
        @continue($p->status === Peminjaman::STATUS_DISETUJUI)
        <dialog id="detail-{{ $p->id }}" aria-labelledby="detail-{{ $p->id }}-title" class="m-auto w-[calc(100%-2rem)] max-w-lg rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
            <div class="p-6">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-3">
                        <h2 id="detail-{{ $p->id }}-title" class="text-xl font-bold">{{ $p->status === Peminjaman::STATUS_DITOLAK ? 'Detail Penolakan Pengajuan' : 'Detail Pengajuan' }}</h2>
                        <x-status-badge :status="$p->status" />
                    </div>
                    <button type="button" data-dialog-close class="text-slate-500 hover:text-slate-900" aria-label="Tutup"><x-icon name="x" class="size-5" /></button>
                </div>
                <dl class="mt-5 grid grid-cols-[130px_1fr] gap-y-3 text-sm">
                    <dt class="text-slate-500">ID Peminjaman</dt><dd class="font-bold">{{ $p->kode_booking }}</dd>
                    <dt class="text-slate-500">Fasilitas</dt><dd>{{ $p->namaFasilitas() }}</dd>
                    <dt class="text-slate-500">Kategori</dt><dd><x-kategori-badge :peminjaman="$p" /></dd>
                    <dt class="text-slate-500">Kegiatan</dt><dd>{{ $p->keperluan }}</dd>
                    <dt class="text-slate-500">Jadwal</dt><dd>{{ $p->labelJadwal('d F Y') }}</dd>
                    <dt class="text-slate-500">Surat izin</dt>
                    <dd><x-surat-izin :peminjaman="$p" /></dd>
                </dl>
                @if ($p->status === Peminjaman::STATUS_DITOLAK)
                    <div class="mt-5 rounded-xl border border-red-200 bg-red-50 p-4">
                        <p class="text-sm font-bold">Alasan Penolakan dari Admin</p>
                        <p class="mt-1.5 text-sm text-slate-600">{{ $p->alasan_penolakan ?: 'Tidak ada alasan tertulis.' }}</p>
                    </div>
                @endif
                <div class="mt-6 flex justify-end gap-3">
                    <button type="button" data-dialog-close class="rounded-lg border border-slate-300 px-5 py-2 text-sm font-medium hover:bg-slate-50">Tutup</button>
                    @if ($p->status === Peminjaman::STATUS_DITOLAK)
                        <a href="{{ route('peminjaman.create', $p->isAlat() ? ['jenis' => 'alat', 'alat_id' => $p->alat_id] : ['jenis' => 'ruangan', 'ruangan_id' => $p->ruangan_id]) }}"
                           class="rounded-lg bg-brand-500 px-5 py-2 text-sm font-semibold text-white hover:bg-brand-600">Ajukan Ulang</a>
                    @endif
                </div>
            </div>
        </dialog>
    @endforeach
@endsection
