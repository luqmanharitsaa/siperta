@extends('layouts.admin')

{{-- UC-08. Gaya mengikuti tabel Admin Portal (2003:9290). --}}
@section('title', 'Pengembalian Alat')
@section('nav', 'pengembalian')
@section('breadcrumb', 'Pengembalian Alat')

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h1 class="text-[28px] leading-9 font-bold">Pengembalian Alat</h1>
            <p class="text-[13px] text-slate-500">Catat pengembalian alat yang sedang dipinjam dan kondisinya saat diterima.</p>
        </div>
        @if ($terlambat > 0)
            <span class="inline-flex items-center gap-2 rounded-lg bg-red-50 px-4 py-2 text-sm font-semibold text-red-700">
                <x-icon name="triangle-alert" class="size-4" /> {{ $terlambat }} peminjaman melewati tanggal kembali
            </span>
        @endif
    </div>

    <div class="mt-6 overflow-hidden rounded-xl border border-slate-200 bg-white">
        <form method="GET" action="{{ route('admin.pengembalian.index') }}" class="flex flex-wrap items-center gap-3 p-5" role="search">
            <div class="relative w-full max-w-[420px]">
                <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                <input type="search" name="q" value="{{ $term }}" placeholder="Cari kode booking, nama/NIM peminjam, atau alat..." aria-label="Cari peminjaman"
                       class="h-10 w-full rounded-lg border border-slate-200 pr-3 pl-9 text-[13px] outline-none focus:border-admin-600 focus:ring-4 focus:ring-admin-100">
            </div>
            <button class="h-10 rounded-lg border border-slate-200 px-4 text-[13px] font-medium hover:bg-slate-50">Cari</button>
            <p class="ml-auto text-xs text-slate-500">{{ $items->total() }} alat sedang dipinjam</p>
        </form>

        <div class="overflow-x-auto">
            <table class="w-full min-w-[900px] text-left text-[13px]">
                <thead class="border-y border-slate-200 bg-slate-50 text-xs text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-medium">Peminjam</th>
                        <th class="px-5 py-3 font-medium">Alat</th>
                        <th class="px-5 py-3 font-medium">Tanggal Pinjam</th>
                        <th class="px-5 py-3 font-medium">Rencana Kembali</th>
                        <th class="px-5 py-3 text-right font-medium">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($items as $p)
                        @php $lewat = $p->tanggal_kembali && today()->gt($p->tanggal_kembali); @endphp
                        <tr class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5">
                                <p class="font-medium">{{ $p->user?->nama }} - {{ $p->user?->nim_nip }}</p>
                                <p class="text-[11px] text-slate-400">{{ $p->kode_booking }}</p>
                            </td>
                            <td class="px-5 py-3.5">
                                <p class="font-medium">{{ $p->alat?->nama_alat }}</p>
                                <p class="text-[11px] text-slate-400">{{ $p->jumlah_pinjam }} unit · {{ $p->alat?->kategori }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $p->tanggal_pinjam->translatedFormat('d M Y') }}</td>
                            <td class="px-5 py-3.5">
                                <span class="text-slate-600">{{ $p->tanggal_kembali?->translatedFormat('d M Y') }}</span>
                                @if ($lewat)
                                    <span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-[11px] font-semibold text-red-600">Terlambat {{ (int) $p->tanggal_kembali->diffInDays(today()) }} hari</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right">
                                <a href="{{ route('admin.pengembalian.create', $p) }}" class="inline-flex items-center gap-1.5 rounded-md bg-admin-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-admin-700">
                                    <x-icon name="package-check" class="size-3.5" /> Catat Pengembalian
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-16 text-center">
                                <p class="text-sm font-semibold">Tidak ada alat yang sedang dipinjam</p>
                                <p class="mt-1 text-[13px] text-slate-500">Alat muncul di sini setelah diserahkan dari halaman verifikasi.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($items->hasPages())
            <div class="flex justify-end border-t border-slate-100 px-5 py-3">{{ $items->onEachSide(1)->links('partials.pagination') }}</div>
        @endif
    </div>

    @if ($riwayat->isNotEmpty())
        <div class="mt-6 rounded-xl border border-slate-200 bg-white p-5">
            <h2 class="text-sm font-bold">Pengembalian Terakhir</h2>
            <ul class="mt-3 divide-y divide-slate-100">
                @foreach ($riwayat as $r)
                    <li class="flex flex-wrap items-center justify-between gap-3 py-2.5 text-[13px]">
                        <span><span class="font-medium">{{ $r->alat?->nama_alat }} × {{ $r->jumlah_pinjam }}</span> <span class="text-slate-500">· {{ $r->user?->nama }} · {{ $r->kode_booking }}</span></span>
                        <span class="flex items-center gap-2">
                            @if ($r->is_terlambat) <span class="rounded bg-red-50 px-1.5 py-0.5 text-[11px] font-semibold text-red-600">Terlambat</span> @endif
                            <x-status-badge :status="$r->status" />
                            <span class="text-xs text-slate-400">{{ $r->waktu_kembali_aktual?->translatedFormat('d M Y, H:i') }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
@endsection
