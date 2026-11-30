@extends('layouts.peminjam')

{{-- UC-03. Acuan Figma: Daftar Ruangan utama (2003:6537) & Daftar Ruangan (2003:7007) --}}
@section('title', 'Daftar Ruangan')
@section('nav', 'ruangan')

@php
    use Illuminate\Support\Carbon;

    $jamMulai = substr($slot['mulai'], 0, 5);
    $jamSelesai = substr($slot['selesai'], 0, 5);
    $slotQuery = ['tanggal' => $slot['tanggal'], 'jam_mulai' => $jamMulai, 'jam_selesai' => $jamSelesai];
    $label = 'mb-2 block text-xs font-medium text-slate-700';
    $field = 'h-10 w-full rounded-lg border border-slate-200 bg-white px-3 text-sm outline-none focus:border-brand-500 focus:ring-4 focus:ring-brand-100';
    $badge = [
        'Tersedia' => 'bg-emerald-50 text-emerald-600',
        'Dipakai' => 'bg-red-50 text-red-600',
        'Perbaikan' => 'bg-amber-50 text-amber-700',
    ];
@endphp

@section('content')
    <div class="mx-auto max-w-[1440px] px-5 py-8 sm:px-8">
        {{-- Banner --}}
        <section class="rounded-2xl bg-gradient-to-r from-slate-900 to-slate-800 px-6 py-8 text-white sm:px-8">
            <span class="rounded-md bg-slate-700/80 px-2.5 py-1 text-[11px] font-semibold tracking-wide uppercase">Sistem Jadwal Real-time</span>
            <h1 class="mt-3 text-2xl font-bold sm:text-[28px]">Katalog Ruangan Fakultas Teknik UNJ</h1>
            <p class="mt-2 text-sm text-slate-300">Pilih tanggal dan rentang jam peminjaman untuk memeriksa ketersediaan ruangan secara langsung di {{ implode(' dan ', config('siperta.gedung')) }}.</p>
        </section>

        {{-- Filter --}}
        <form method="GET" action="{{ route('katalog.ruangan') }}" class="mt-6 rounded-xl border border-slate-200 bg-white p-5" role="search">
            <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-[1.2fr_0.85fr_0.85fr_1fr_1fr_1.3fr_auto] lg:items-end">
                <div>
                    <label for="tanggal" class="{{ $label }}">Tanggal Peminjaman</label>
                    <input id="tanggal" name="tanggal" type="date" value="{{ $slot['tanggal'] }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="jam_mulai" class="{{ $label }}">Jam Mulai</label>
                    <input id="jam_mulai" name="jam_mulai" type="time" step="900" value="{{ $jamMulai }}" class="{{ $field }}">
                </div>
                <div>
                    <label for="jam_selesai" class="{{ $label }}">Jam Selesai</label>
                    <input id="jam_selesai" name="jam_selesai" type="time" step="900" value="{{ $jamSelesai }}"
                           @class([$field, 'border-red-400' => $slotErrors->has('jam_selesai')])>
                </div>
                <div>
                    <label for="gedung" class="{{ $label }}">Gedung</label>
                    <select id="gedung" name="gedung" class="{{ $field }}">
                        <option value="">Semua Gedung</option>
                        @foreach (config('siperta.gedung') as $g)
                            <option value="{{ $g }}" @selected($gedung === $g)>{{ $g }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="lantai" class="{{ $label }}">Lantai</label>
                    <select id="lantai" name="lantai" class="{{ $field }}">
                        <option value="">Semua Lantai</option>
                        @foreach ($opsiLantai as $l)
                            <option value="{{ $l }}" @selected($lantai === $l)>Lantai {{ $l }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="q" class="{{ $label }}">Cari Ruangan</label>
                    <div class="relative">
                        <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                        <input id="q" name="q" type="search" value="{{ $term }}" placeholder="Contoh: Lab Komputer" class="{{ $field }} pl-9">
                    </div>
                </div>
                <button type="submit" class="inline-flex h-10 items-center justify-center gap-2 rounded-lg bg-brand-500 px-5 text-sm font-semibold text-white hover:bg-brand-600">
                    <x-icon name="search" class="size-4" /> Periksa Ketersediaan
                </button>
            </div>

            @if ($slotErrors->any())
                <div class="mt-4 flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                    <x-icon name="circle-alert" class="mt-0.5 size-4 shrink-0" />
                    <div>
                        <p>{{ $slotErrors->first() }}</p>
                        <p class="mt-0.5 text-xs text-red-600">Status di bawah memakai waktu default.</p>
                    </div>
                </div>
            @endif
        </form>

        {{-- Hasil --}}
        <div class="mt-8 flex flex-wrap items-end justify-between gap-4">
            <div>
                <h2 class="text-lg font-bold">Hasil Pencarian Ruangan</h2>
                <p class="mt-0.5 text-sm text-slate-500">
                    {{ $ruangans->total() }} ruangan · status untuk {{ Carbon::parse($slot['tanggal'])->translatedFormat('l, d F Y') }}, {{ $jamMulai }}–{{ $jamSelesai }} WIB
                </p>
            </div>
            {{ $ruangans->onEachSide(1)->links('partials.pagination', ['accent' => 'brand']) }}
        </div>

        @if ($ruangans->isEmpty())
            <div class="mt-6 flex flex-col items-center rounded-xl border border-slate-200 bg-white px-6 py-16 text-center">
                <span class="flex size-12 items-center justify-center rounded-full bg-slate-100 text-slate-400"><x-icon name="inbox" class="size-6" /></span>
                <p class="mt-3 text-sm font-semibold">Tidak ada ruangan yang cocok</p>
                <p class="mt-1 text-sm text-slate-500">Ubah filter gedung, lantai, atau kata kunci pencarian.</p>
            </div>
        @else
            <div class="mt-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                @foreach ($ruangans as $r)
                    @php
                        $status = $r->status_slot;
                        $pc = collect($r->fasilitas ?? [])->first(fn ($f) => preg_match('/\b(pc|komputer)\b/i', $f));
                        $pcUnit = $pc && preg_match('/(\d+)/', $pc, $m) ? (int) $m[1] : 0;
                    @endphp
                    <article class="flex flex-col overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <a href="{{ route('katalog.ruangan.show', [$r, ...$slotQuery]) }}" class="flex h-40 items-center justify-center bg-slate-50 text-slate-300 hover:text-slate-400" aria-label="Detail {{ $r->nama_ruang }}">
                            @if ($r->foto)
                                <img src="{{ asset('storage/'.$r->foto) }}" alt="" class="size-full object-cover" loading="lazy">
                            @else
                                <x-icon name="monitor" class="size-8" />
                            @endif
                        </a>
                        <div class="flex flex-1 flex-col p-5">
                            <div class="flex items-start justify-between gap-3">
                                <h3 class="text-base font-bold">
                                    <a href="{{ route('katalog.ruangan.show', [$r, ...$slotQuery]) }}" class="hover:underline">{{ $r->nama_ruang }}</a>
                                </h3>
                                <span class="shrink-0 rounded-md px-2 py-1 text-xs font-semibold {{ $badge[$status] }}">{{ $status }}</span>
                            </div>
                            <p class="mt-1 text-xs text-slate-500">{{ $r->gedung }} · Lantai {{ $r->lantai }}</p>
                            <div class="mt-4 flex items-center justify-between text-xs text-slate-600">
                                <span class="flex items-center gap-1.5"><x-icon name="users" class="size-4 text-slate-400" /> Kapasitas: {{ $r->kapasitas }} Orang</span>
                                <span class="flex items-center gap-1.5"><x-icon name="monitor" class="size-4 text-slate-400" /> PC: {{ $pcUnit }} Unit</span>
                            </div>

                            @if ($status === 'Dipakai')
                                <div class="mt-4 rounded-lg border border-red-100 bg-red-50/60 p-3">
                                    <p class="text-[11px] font-semibold tracking-wide text-red-700 uppercase">Jadwal sudah terisi</p>
                                    <ul class="mt-1.5 space-y-1">
                                        @foreach ($r->jadwal_bentrok as $j)
                                            <li class="flex gap-2 text-xs text-slate-700">
                                                <span class="shrink-0 font-semibold">{{ substr($j->jam_mulai, 0, 5) }}–{{ substr($j->jam_selesai, 0, 5) }}</span>
                                                <span class="truncate text-slate-500" title="{{ $j->keperluan }}">{{ $j->keperluan }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div class="mt-auto pt-5">
                                @if ($status === 'Tersedia')
                                    <a href="{{ route('peminjaman.create', ['jenis' => 'ruangan', 'ruangan_id' => $r->id, ...$slotQuery]) }}"
                                       class="flex h-10 items-center justify-center rounded-lg bg-brand-500 text-sm font-semibold text-white hover:bg-brand-600">Booking Sekarang</a>
                                @else
                                    <a href="{{ route('katalog.ruangan.show', [$r, ...$slotQuery]) }}"
                                       class="flex h-10 items-center justify-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-500 hover:bg-slate-200">Lihat Detail</a>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        @endif
    </div>
@endsection
