@extends('layouts.peminjam')

{{-- Acuan Figma: BERANDA (2003:6427) --}}
@section('title', 'Beranda')
@section('nav', 'beranda')
@section('navVariant', 'dark')

@php
    use Illuminate\Support\Facades\Route;

    $urlRuangan = Route::has('katalog.ruangan') ? route('katalog.ruangan') : '#status-fasilitas';
    $urlAlat = Route::has('katalog.alat') ? route('katalog.alat') : '#status-fasilitas';
    $urlStatus = Route::has('peminjaman.index') ? route('peminjaman.index') : null;

    $badgeTone = [
        'emerald' => 'bg-emerald-100 text-emerald-700',
        'red' => 'bg-red-100 text-red-600',
        'blue' => 'bg-admin-100 text-admin-600',
    ];
    $statTone = [
        'amber' => 'bg-amber-50 text-amber-600',
        'emerald' => 'bg-emerald-50 text-emerald-600',
        'slate' => 'bg-slate-100 text-slate-600',
        'red' => 'bg-red-50 text-red-600',
    ];
@endphp

@section('content')
    {{-- ============ HERO ============ --}}
    <section class="relative isolate overflow-hidden">
        <img src="{{ asset('images/hero-ft-unj.jpg') }}" alt="" class="absolute inset-0 -z-20 size-full object-cover" fetchpriority="high">
        <div class="absolute inset-0 -z-10 bg-black/55"></div>
        <div class="absolute inset-x-0 bottom-0 -z-10 h-40 bg-gradient-to-b from-transparent to-slate-50"></div>

        <div class="mx-auto flex min-h-[520px] max-w-[1440px] flex-col justify-center gap-8 px-5 py-20 sm:px-10 lg:min-h-[759px] lg:px-20">
            <span class="w-fit rounded-full bg-brand-500 px-3 py-1.5 text-xs leading-[15px] font-bold text-white uppercase">Fakultas Teknik UNJ</span>
            <h1 class="max-w-[1280px] text-3xl leading-tight font-extrabold text-white sm:text-4xl lg:text-5xl lg:leading-[53px]">
                Layanan Peminjaman Ruangan &amp; Alat Praktikum Fakultas Teknik UNJ
            </h1>
            <p class="text-base leading-[29px] text-white sm:text-lg">
                Kemudahan akses fasilitas laboratorium, ruang kelas, dan peralatan akademik secara transparan dan terintegrasi.
            </p>
            <div class="flex flex-wrap gap-4">
                <a href="{{ $urlRuangan }}" class="rounded-lg bg-brand-500 px-8 py-4 text-base leading-[19px] font-semibold text-white transition hover:bg-brand-600">Pinjam Ruangan</a>
                <a href="{{ $urlAlat }}" class="rounded-lg border-[1.5px] border-slate-900 bg-slate-900 px-8 py-4 text-base leading-[19px] font-semibold text-white transition hover:bg-slate-800">Pinjam Alat</a>
            </div>
        </div>
    </section>

    {{-- ============ RINGKASAN PEMINJAMAN SAYA ============ --}}
    <section id="ringkasan" class="mx-auto max-w-[1440px] scroll-mt-6 px-5 pt-10 sm:px-10 lg:px-20">
        <div class="flex flex-wrap items-end justify-between gap-4">
            <div class="flex flex-col gap-2">
                <h2 class="text-2xl leading-[34px] font-bold sm:text-[28px]">Ringkasan Peminjaman Saya</h2>
                <p class="text-base text-slate-500">Halo, {{ auth()->user()->nama }}. Berikut status {{ $totalPeminjaman }} pengajuan Anda.</p>
            </div>
            @if ($urlStatus)
                <a href="{{ $urlStatus }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-500 hover:text-brand-700">
                    Lihat semua <x-icon name="arrow-right" class="size-4" />
                </a>
            @endif
        </div>

        <div class="mt-8 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($ringkasan as $item)
                <div class="flex items-center gap-4 rounded-2xl border border-slate-200 bg-white p-6">
                    <span class="flex size-12 shrink-0 items-center justify-center rounded-xl {{ $statTone[$item['tone']] }}">
                        <x-icon :name="$item['icon']" class="size-6" />
                    </span>
                    <div>
                        <p class="text-[28px] leading-8 font-bold">{{ $item['total'] }}</p>
                        <p class="text-sm text-slate-500">{{ $item['label'] }}</p>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="mt-6 overflow-hidden rounded-2xl border border-slate-200 bg-white">
            <div class="border-b border-slate-200 px-6 py-4">
                <h3 class="text-base font-bold">Pengajuan Terbaru</h3>
            </div>
            @forelse ($terbaru as $p)
                <div class="flex flex-col gap-3 border-b border-slate-100 px-6 py-4 last:border-b-0 sm:flex-row sm:items-center sm:justify-between">
                    <div class="min-w-0">
                        <p class="truncate text-sm font-semibold">
                            {{ $p->jenis === \App\Models\Peminjaman::JENIS_RUANGAN ? $p->ruangan?->nama_ruang : $p->alat?->nama_alat }}
                            @if ($p->jumlah_pinjam)
                                <span class="font-normal text-slate-500">× {{ $p->jumlah_pinjam }}</span>
                            @endif
                        </p>
                        <p class="mt-0.5 text-xs text-slate-500">
                            {{ $p->kode_booking }} · {{ $p->tanggal_pinjam->translatedFormat('d M Y') }}
                            @if ($p->jam_mulai)
                                · {{ substr($p->jam_mulai, 0, 5) }}–{{ substr($p->jam_selesai, 0, 5) }} WIB
                            @endif
                        </p>
                    </div>
                    <x-status-badge :status="$p->status" />
                </div>
            @empty
                <div class="flex flex-col items-center gap-3 px-6 py-12 text-center">
                    <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                        <x-icon name="inbox" class="size-6" />
                    </span>
                    <p class="text-sm font-semibold">Belum ada pengajuan peminjaman</p>
                    <p class="max-w-sm text-sm text-slate-500">Mulai dengan memilih ruangan atau alat yang ingin Anda pinjam.</p>
                    <div class="mt-2 flex flex-wrap justify-center gap-3">
                        <a href="{{ $urlRuangan }}" class="rounded-lg bg-brand-500 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-600">Katalog Ruangan</a>
                        <a href="{{ $urlAlat }}" class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Katalog Alat</a>
                    </div>
                </div>
            @endforelse
        </div>
    </section>

    {{-- ============ STATUS FASILITAS ============ --}}
    <section id="status-fasilitas" class="mx-auto max-w-[1440px] scroll-mt-6 px-5 py-20 sm:px-10 lg:px-20">
        <div class="flex flex-col gap-2">
            <h2 class="text-2xl leading-[34px] font-bold sm:text-[28px]">Status Fasilitas Saat Ini</h2>
            <p class="text-base text-slate-500">Informasi ketersediaan ruangan dan peralatan laboratorium.</p>
        </div>

        <div class="mt-10 grid gap-6 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($fasilitas as $f)
                <div class="flex flex-col gap-4 rounded-2xl border border-slate-200 bg-white p-6">
                    <div class="flex flex-col gap-3">
                        <h3 class="text-lg leading-[22px] font-bold">{{ $f['nama'] }}</h3>
                        <span class="w-fit rounded-full px-2.5 py-1 text-xs leading-[15px] font-bold uppercase {{ $badgeTone[$f['tone']] }}">{{ $f['label'] }}</span>
                    </div>
                    <p class="text-sm text-slate-500">{{ $f['keterangan'] }}</p>
                </div>
            @endforeach
        </div>
    </section>

    {{-- ============ TATA CARA ============ --}}
    <section class="bg-white">
        <div class="mx-auto max-w-[1440px] px-5 py-20 sm:px-10 lg:px-20">
            <div class="flex flex-wrap items-end justify-between gap-4">
                <div class="flex flex-col gap-2">
                    <h2 class="text-2xl leading-[34px] font-bold sm:text-[28px]">Tata Cara Peminjaman</h2>
                    <p class="text-base text-slate-500">Proses yang mudah dan cepat untuk mengakses fasilitas.</p>
                </div>
                <a href="{{ route('panduan') }}" class="inline-flex items-center gap-1.5 text-sm font-semibold text-brand-500 hover:text-brand-700">
                    Panduan lengkap <x-icon name="arrow-right" class="size-4" />
                </a>
            </div>
            <div class="mt-10">
                @include('partials.langkah-peminjaman')
            </div>
        </div>
    </section>
@endsection
