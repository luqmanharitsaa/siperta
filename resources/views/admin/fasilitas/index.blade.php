@extends('layouts.admin')

{{-- UC-09 & UC-10. Acuan Figma: Admin Portal - manajemen (2003:9640), dropdown Ruangan/Alat (2003:10308) --}}
@section('title', 'Manajemen Ruangan & Alat')
@section('nav', 'fasilitas')
@section('breadcrumb', 'Manajemen Ruangan & Alat')

@php
    use App\Http\Controllers\Admin\FasilitasController;
    use App\Models\Alat;
    use App\Models\Ruangan;
    use Illuminate\Support\Facades\Route;

    $jadwalUrl = Route::has('admin.kalender.index') ? route('admin.kalender.index') : null;

    $statusPill = [
        Ruangan::STATUS_TERSEDIA => 'bg-emerald-50 text-emerald-700',
        Ruangan::STATUS_PERBAIKAN => 'bg-red-50 text-red-600',
        Alat::KONDISI_BAIK => 'bg-emerald-50 text-emerald-700',
        Alat::KONDISI_PERLU_KALIBRASI => 'bg-amber-50 text-amber-700',
        Alat::KONDISI_RUSAK => 'bg-red-50 text-red-600',
    ];
@endphp

@section('content')
    <div class="flex flex-wrap items-start justify-between gap-4">
        <div class="flex flex-col gap-1">
            <h1 class="text-[28px] leading-9 font-bold">Manajemen Ruangan &amp; Alat</h1>
            <p class="text-[13px] text-slate-500">Kelola inventaris ruangan, spesifikasi fasilitas, dan stok peralatan praktikum.</p>
        </div>

        {{-- Tombol Tambah Fasilitas + pilihan jenis (Figma 2003:10308) --}}
        <details class="group relative">
            <summary class="inline-flex cursor-pointer list-none items-center gap-2 rounded-lg bg-admin-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-admin-700 [&::-webkit-details-marker]:hidden">
                <x-icon name="plus" class="size-4" /> Tambah Fasilitas
                <x-icon name="chevron-down" class="size-4 transition group-open:rotate-180" />
            </summary>
            <div class="absolute right-0 z-20 mt-2 w-60 rounded-lg border border-slate-200 bg-white p-1.5 shadow-lg">
                <a href="{{ route('admin.ruangan.create') }}" class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm text-slate-700 hover:bg-slate-50">
                    <x-icon name="building" class="size-4 text-slate-500" /> Ruangan
                </a>
                <a href="{{ route('admin.alat.create') }}" class="flex items-center gap-3 rounded-md px-3 py-2.5 text-sm text-slate-700 hover:bg-slate-50">
                    <x-icon name="package" class="size-4 text-slate-500" /> Alat
                </a>
            </div>
        </details>
    </div>

    {{-- Tab filter --}}
    <div class="mt-6 flex flex-wrap gap-3">
        @foreach (FasilitasController::TABS as $key => $label)
            @php $isActive = $tab === $key; @endphp
            <a href="{{ route('admin.fasilitas.index', array_filter(['tab' => $key === 'semua' ? null : $key, 'q' => $term])) }}"
               @if ($isActive) aria-current="page" @endif
               @class([
                   'rounded-lg border px-5 py-2 text-sm transition',
                   'border-admin-100 bg-admin-50 font-semibold text-admin-600' => $isActive,
                   'border-slate-200 bg-white font-medium text-slate-600 hover:bg-slate-50' => ! $isActive,
               ])>{{ $label }} ({{ $counts[$key] }})</a>
        @endforeach
    </div>

    {{-- Pencarian --}}
    <form method="GET" action="{{ route('admin.fasilitas.index') }}" class="mt-4 flex flex-wrap items-center gap-3" role="search">
        @if ($tab !== 'semua')
            <input type="hidden" name="tab" value="{{ $tab }}">
        @endif
        <div class="relative w-full max-w-[475px]">
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $term }}" placeholder="Cari nama ruangan, gedung, alat, atau kategori..." aria-label="Cari fasilitas"
                   class="h-10 w-full rounded-lg border border-slate-200 bg-white pr-4 pl-10 text-[13px] outline-none placeholder:text-slate-400 focus:border-admin-600 focus:ring-4 focus:ring-admin-100">
        </div>
        <button type="submit" class="h-10 rounded-lg border border-slate-200 bg-white px-4 text-[13px] font-medium text-slate-700 hover:bg-slate-50">Cari</button>
        @if ($term !== '')
            <a href="{{ route('admin.fasilitas.index', array_filter(['tab' => $tab === 'semua' ? null : $tab])) }}" class="text-[13px] font-medium text-slate-500 hover:text-slate-900">Hapus pencarian</a>
        @endif
        <p class="ml-auto text-xs text-slate-500">Menampilkan {{ $items->count() }} dari {{ $items->total() }} fasilitas</p>
    </form>

    {{-- Grid kartu --}}
    @if ($items->isEmpty())
        <div class="mt-4 flex flex-col items-center rounded-xl border border-slate-200 bg-white px-6 py-16 text-center">
            <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-icon name="inbox" class="size-6" /></span>
            <p class="mt-3 text-sm font-semibold">Tidak ada fasilitas ditemukan</p>
            <p class="mt-1 text-[13px] text-slate-500">
                @if ($term !== '')
                    Tidak ada hasil untuk "{{ $term }}" di tab ini. Coba kata kunci lain.
                @else
                    Belum ada data di kategori ini. Gunakan tombol Tambah Fasilitas.
                @endif
            </p>
        </div>
    @else
        <div class="mt-4 grid gap-5 sm:grid-cols-2 xl:grid-cols-3">
            @foreach ($items as $item)
                @php
                    $isRuangan = $item->jenis === 'ruangan';
                    $kode = $isRuangan ? Ruangan::kodeDari($item->id) : Alat::kodeDari($item->id);
                    $editUrl = $isRuangan ? route('admin.ruangan.edit', $item->id) : route('admin.alat.edit', $item->id);
                    $deleteUrl = $isRuangan ? route('admin.ruangan.destroy', $item->id) : route('admin.alat.destroy', $item->id);
                    $habis = ! $isRuangan && (int) $item->jumlah === 0;
                    $rincian = $isRuangan ? null : (new Alat(['jumlah_stok' => (int) $item->jumlah, 'stok_perlu_kalibrasi' => (int) $item->kalibrasi, 'stok_rusak' => (int) $item->rusak]));
                    $pill = $habis ? 'bg-red-50 text-red-600' : ($statusPill[$item->status] ?? 'bg-slate-100 text-slate-600');
                    $pillLabel = $habis ? 'Stok Baik Habis' : ($isRuangan ? $item->status : 'Tersedia');
                    $pill = $habis ? $pill : ($isRuangan ? $pill : 'bg-emerald-50 text-emerald-700');
                @endphp
                <article class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white">
                    {{-- Media --}}
                    <div class="relative h-[130px] bg-gradient-to-br {{ $isRuangan ? 'from-admin-50 to-slate-100' : 'from-slate-100 to-slate-200' }}">
                        @if ($item->foto)
                            <img src="{{ asset('storage/'.$item->foto) }}" alt="" class="size-full object-cover" loading="lazy">
                        @else
                            <div class="flex size-full items-center justify-center text-slate-300">
                                <x-icon :name="$isRuangan ? 'building' : 'package'" class="size-12" />
                            </div>
                        @endif
                        <span class="absolute top-3 left-3 rounded-md bg-white px-3 py-1.5 text-[10px] font-semibold tracking-wide text-slate-700 uppercase shadow-sm">
                            {{ $isRuangan ? 'Ruangan' : 'Alat' }} · {{ $kode }}
                        </span>

                        <details class="absolute top-3 right-3">
                            <summary class="flex size-7 cursor-pointer list-none items-center justify-center rounded-md bg-white text-slate-600 shadow-sm hover:bg-slate-50 [&::-webkit-details-marker]:hidden" aria-label="Aksi lain untuk {{ $item->nama }}">
                                <x-icon name="ellipsis" class="size-4" />
                            </summary>
                            <div class="absolute right-0 z-10 mt-1 w-40 rounded-lg border border-slate-200 bg-white p-1 shadow-lg">
                                <a href="{{ $editUrl }}" class="flex items-center gap-2 rounded-md px-3 py-2 text-[13px] text-slate-700 hover:bg-slate-50">
                                    <x-icon name="pencil" class="size-3.5" /> Edit
                                </a>
                                <button type="button" data-dialog-open="hapus-fasilitas"
                                        data-dialog-action="{{ $deleteUrl }}" data-dialog-text="{{ $item->nama }} ({{ $kode }})"
                                        class="flex w-full items-center gap-2 rounded-md px-3 py-2 text-left text-[13px] text-red-600 hover:bg-red-50">
                                    <x-icon name="trash" class="size-3.5" /> Hapus
                                </button>
                            </div>
                        </details>
                    </div>

                    {{-- Isi --}}
                    <div class="flex flex-1 flex-col p-4">
                        <h2 class="text-[15px] font-semibold">{{ $item->nama }}</h2>
                        <p class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                            <x-icon name="map-pin" class="size-4 shrink-0" />
                            {{ $isRuangan ? "{$item->lokasi} Lt. {$item->lantai}" : $item->lokasi }}
                        </p>
                        <div class="mt-2 flex items-center justify-between gap-2">
                            <p class="flex items-center gap-2 text-xs text-slate-600">
                                <x-icon :name="$isRuangan ? 'users' : 'package'" class="size-4 shrink-0 text-slate-500" />
                                @if ($isRuangan)
                                    Kapasitas {{ $item->jumlah }}
                                @else
                                    <span><span class="font-semibold">{{ $rincian->totalUnit() }} unit</span> <span class="text-slate-500">· {{ $rincian->rincianStok() }}</span></span>
                                @endif
                            </p>
                            <span class="inline-flex items-center gap-1.5 rounded-full px-2.5 py-1 text-[11px] font-semibold whitespace-nowrap {{ $pill }}">
                                <span class="size-1.5 rounded-full bg-current"></span>{{ $pillLabel }}
                            </span>
                        </div>

                        <div class="mt-auto flex gap-2 pt-4">
                            <a href="{{ $editUrl }}" class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg border border-slate-200 py-2 text-xs font-medium text-slate-700 hover:bg-slate-50">
                                <x-icon name="pencil" class="size-3.5" /> Edit
                            </a>
                            @if ($jadwalUrl)
                                <a href="{{ $jadwalUrl }}?jenis={{ $item->jenis }}" title="Lihat jadwal {{ $isRuangan ? 'ruangan' : 'alat' }} di kalender" class="inline-flex flex-[2] items-center justify-center gap-2 rounded-lg bg-admin-50 py-2 text-xs font-semibold text-admin-600 hover:bg-admin-100">
                                    <x-icon name="calendar-days" class="size-3.5" /> Atur Jadwal
                                </a>
                            @else
                                <button type="button" data-dialog-open="hapus-fasilitas"
                                        data-dialog-action="{{ $deleteUrl }}" data-dialog-text="{{ $item->nama }} ({{ $kode }})"
                                        class="inline-flex flex-1 items-center justify-center gap-2 rounded-lg border border-red-200 py-2 text-xs font-medium text-red-600 hover:bg-red-50">
                                    <x-icon name="trash" class="size-3.5" /> Hapus
                                </button>
                            @endif
                        </div>
                    </div>
                </article>
            @endforeach
        </div>

        <div class="mt-5 flex flex-wrap items-center justify-between gap-4">
            <p class="text-[13px] text-slate-500">
                Menampilkan {{ $items->firstItem() }}–{{ $items->lastItem() }} dari {{ $items->total() }} fasilitas
            </p>
            {{ $items->onEachSide(1)->links('partials.pagination') }}
        </div>
    @endif

    @include('partials.dialog-hapus', [
        'id' => 'hapus-fasilitas',
        'judul' => 'Hapus fasilitas?',
        'pesanAwal' => 'Data',
        'pesanAkhir' => 'akan dihapus permanen. Fasilitas yang masih memiliki peminjaman tidak dapat dihapus.',
    ])
@endsection
