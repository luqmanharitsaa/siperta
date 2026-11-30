@extends('layouts.peminjam')

{{-- UC-02. Acuan Figma: DAFTAR ALAT (2003:7367) --}}
@section('title', 'Katalog Alat')
@section('nav', 'alat')

@php
    use App\Http\Controllers\Peminjam\KatalogAlatController;

    $chip = 'rounded-full border px-4 py-2 text-sm font-medium transition';
    $baseQuery = array_filter(['q' => $term, 'ketersediaan' => $ketersediaan]);
@endphp

@section('content')
    <div class="mx-auto max-w-[1440px] px-5 py-8 sm:px-10">
        {{-- Banner --}}
        <section class="rounded-2xl bg-gradient-to-r from-slate-900 to-slate-800 px-6 py-8 text-white sm:px-8">
            <span class="rounded-md bg-slate-700/80 px-2.5 py-1 text-[11px] font-semibold tracking-wide uppercase">Stok Real-time</span>
            <h1 class="mt-3 text-2xl font-bold sm:text-[28px]">Katalog Alat &amp; Peralatan Praktikum FT UNJ</h1>
            <p class="mt-2 text-base text-slate-200">Peminjaman proyektor, kamera, alat ukur, dan peralatan laboratorium FT UNJ.</p>
        </section>

        {{-- Filter --}}
        <form method="GET" action="{{ route('katalog.alat') }}" class="mt-6 rounded-xl border border-slate-200 bg-white p-6" role="search">
            @if ($kategori)
                <input type="hidden" name="kategori" value="{{ $kategori }}">
            @endif
            <div class="flex flex-col gap-3 sm:flex-row">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-4 size-5 -translate-y-1/2 text-slate-400" />
                    <input type="search" name="q" value="{{ $term }}" placeholder="Cari nama alat (misal: Proyektor Epson, Osiloskop)..." aria-label="Cari alat"
                           class="h-12 w-full rounded-lg border border-slate-200 bg-slate-50 pr-4 pl-12 text-sm outline-none placeholder:text-slate-400 focus:border-brand-500 focus:bg-white focus:ring-4 focus:ring-brand-100">
                </div>
                <select name="ketersediaan" aria-label="Filter ketersediaan" onchange="this.form.submit()"
                        class="h-12 rounded-lg border border-slate-200 bg-white px-4 text-sm outline-none focus:border-brand-500 sm:w-56">
                    <option value="">Semua Ketersediaan</option>
                    @foreach (KatalogAlatController::KETERSEDIAAN as $value => $label)
                        <option value="{{ $value }}" @selected($ketersediaan === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <button type="submit" class="h-12 rounded-lg bg-brand-500 px-6 text-sm font-semibold text-white hover:bg-brand-600">Cari</button>
            </div>

            <div class="mt-5 flex flex-wrap gap-3">
                <a href="{{ route('katalog.alat', $baseQuery) }}"
                   @class([$chip, 'border-brand-500 bg-brand-500 text-white' => ! $kategori, 'border-slate-200 text-slate-700 hover:bg-slate-50' => $kategori])>Semua Alat</a>
                @foreach ($kategoris as $k)
                    <a href="{{ route('katalog.alat', [...$baseQuery, 'kategori' => $k]) }}"
                       @class([$chip, 'border-brand-500 bg-brand-500 text-white' => $kategori === $k, 'border-slate-200 text-slate-700 hover:bg-slate-50' => $kategori !== $k])>{{ $k }}</a>
                @endforeach
            </div>
        </form>

        <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold">Daftar Alat</h2>
                <p class="mt-0.5 text-sm text-slate-500">{{ $alats->total() }} alat ditemukan</p>
            </div>
            @if ($term !== '' || $kategori || $ketersediaan)
                <a href="{{ route('katalog.alat') }}" class="text-sm font-medium text-brand-500 hover:text-brand-700">Reset filter</a>
            @endif
        </div>

        @if ($alats->isEmpty())
            <div class="mt-6 flex flex-col items-center rounded-xl border border-slate-200 bg-white px-6 py-16 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-icon name="inbox" class="size-6" /></span>
                <p class="mt-3 text-sm font-semibold">Tidak ada alat yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Coba kata kunci lain atau ubah filter kategori dan ketersediaan.</p>
            </div>
        @else
            <div class="mt-5 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($alats as $a)
                    @php
                        $bisa = $a->bisaDipinjam();
                        // Ketersediaan murni dari stok kondisi Baik; unit rusak/kalibrasi hanya informasi.
                        $kondisi = $bisa
                            ? ['text-emerald-600', 'circle-check', 'Tersedia (kondisi baik)']
                            : ['text-red-600', 'circle-alert', 'Tidak ada unit kondisi baik'];
                        $nonaktif = $a->stok_perlu_kalibrasi + $a->stok_rusak;
                    @endphp
                    <article @class(['flex flex-col overflow-hidden rounded-xl border bg-white', 'border-slate-200' => $bisa, 'border-slate-200 opacity-90' => ! $bisa])>
                        <div class="relative flex h-36 items-center justify-center bg-slate-100 text-slate-300">
                            @if ($a->foto)
                                <img src="{{ asset('storage/'.$a->foto) }}" alt="" @class(['size-full object-cover', 'grayscale' => ! $bisa]) loading="lazy">
                            @else
                                <x-icon name="package" class="size-10" />
                            @endif
                            @unless ($bisa)
                                <span class="absolute top-3 right-3 rounded-md bg-red-600 px-2.5 py-1 text-[11px] font-bold text-white shadow-sm">
                                    Habis / Tidak Tersedia
                                </span>
                            @endunless
                        </div>
                        <div class="flex flex-1 flex-col p-4">
                            <span class="w-fit rounded bg-slate-100 px-2 py-1 text-[11px] font-semibold tracking-wide text-slate-600 uppercase">{{ $a->kategori }}</span>
                            <h3 class="mt-3 text-base leading-snug font-bold">{{ $a->nama_alat }}</h3>
                            <p class="mt-2 line-clamp-2 text-sm text-slate-500">
                                @if ($a->spesifikasi) {{ $a->spesifikasi }} | @endif
                                Stok Tersedia: <span @class(['font-semibold', 'text-red-600' => $a->jumlah_stok <= 0, 'text-slate-700' => $a->jumlah_stok > 0])>{{ $a->jumlah_stok }} Unit</span>
                            </p>
                            <p class="mt-3 flex items-center gap-1.5 text-xs font-semibold {{ $kondisi[0] }}">
                                <x-icon :name="$kondisi[1]" class="size-4" /> {{ $kondisi[2] }}
                                @if ($a->status_kalibrasi) <span class="font-normal text-slate-500">· {{ $a->status_kalibrasi }}</span> @endif
                            </p>
                            @if ($nonaktif > 0)
                                <p class="mt-1 text-[11px] text-slate-400">+{{ $nonaktif }} unit sedang {{ $a->stok_rusak > 0 && $a->stok_perlu_kalibrasi > 0 ? 'rusak/kalibrasi' : ($a->stok_rusak > 0 ? 'rusak' : 'dikalibrasi') }} (tidak dapat dipinjam)</p>
                            @endif

                            <div class="mt-auto pt-4">
                                @if ($bisa)
                                    <a href="{{ route('peminjaman.create', ['jenis' => 'alat', 'alat_id' => $a->id]) }}"
                                       class="flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-500 text-sm font-semibold text-white hover:bg-brand-600">
                                        <x-icon name="calendar" class="size-4" /> Pinjam Alat Ini
                                    </a>
                                @else
                                    <button type="button" disabled aria-disabled="true"
                                            class="flex h-10 w-full cursor-not-allowed items-center justify-center gap-2 rounded-lg bg-slate-100 text-sm font-semibold text-slate-400">
                                        <x-icon name="calendar" class="size-4" /> Tidak Dapat Dipinjam
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="mt-8 flex justify-center">
                {{ $alats->onEachSide(1)->links('partials.pagination', ['accent' => 'brand']) }}
            </div>
        @endif
    </div>
@endsection
