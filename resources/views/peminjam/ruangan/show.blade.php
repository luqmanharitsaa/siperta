@extends('layouts.peminjam')

{{-- UC-03 detail. Acuan Figma: Facility detail / Desktop / Master (2003:11592) --}}
@section('title', $ruangan->nama_ruang)
@section('nav', 'ruangan')

@php
    use App\Models\Ruangan;
    use Illuminate\Support\Carbon;

    $jamMulai = substr($slot['mulai'], 0, 5);
    $jamSelesai = substr($slot['selesai'], 0, 5);
    $slotQuery = ['tanggal' => $slot['tanggal'], 'jam_mulai' => $jamMulai, 'jam_selesai' => $jamSelesai];
    $fasilitas = $ruangan->fasilitas ?? [];
    $pc = collect($fasilitas)->first(fn ($f) => preg_match('/\b(pc|komputer)\b/i', $f));
    $pcUnit = $pc && preg_match('/(\d+)/', $pc, $m) ? (int) $m[1] : 0;
    $statusInfo = [
        'Tersedia' => ['text-emerald-600', 'Tersedia untuk dipinjam'],
        'Dipakai' => ['text-red-600', 'Sudah dipakai pada jam yang dipilih'],
        'Perbaikan' => ['text-amber-600', 'Sedang dalam perbaikan'],
    ][$statusSlot];
@endphp

@section('content')
    <div class="mx-auto max-w-[1440px] px-5 py-8 sm:px-10 lg:px-16">
        <div class="flex flex-wrap items-center justify-between gap-3 text-sm">
            <a href="{{ route('katalog.ruangan', $slotQuery) }}" class="inline-flex items-center gap-2 text-slate-600 hover:text-slate-900">
                <x-icon name="arrow-left" class="size-4" /> Kembali ke Hasil Pencarian
            </a>
            <nav class="text-xs text-slate-500" aria-label="Breadcrumb">
                <a href="{{ route('katalog.ruangan') }}" class="hover:text-slate-900">Katalog Ruangan</a>
                <span class="mx-1.5 text-slate-300">/</span>
                <span class="font-medium text-slate-900">{{ $ruangan->nama_ruang }}</span>
            </nav>
        </div>

        <div class="mt-6 grid gap-8 lg:grid-cols-[1fr_512px]">
            {{-- Kiri --}}
            <div>
                <div class="flex h-72 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-admin-50/60">
                    @if ($ruangan->foto)
                        <img src="{{ asset('storage/'.$ruangan->foto) }}" alt="Foto {{ $ruangan->nama_ruang }}" class="size-full object-cover">
                    @else
                        <span class="flex size-16 items-center justify-center rounded-2xl bg-white text-slate-400 shadow-sm"><x-icon name="building" class="size-8" /></span>
                    @endif
                </div>

                <div class="mt-8 flex flex-wrap items-center gap-3 text-xs">
                    <span class="rounded-md bg-admin-50 px-2 py-1 font-semibold text-admin-700">{{ Ruangan::kodeDari($ruangan->id) }}</span>
                    <span class="inline-flex items-center gap-1.5 font-medium {{ $statusInfo[0] }}">
                        <span class="size-1.5 rounded-full bg-current"></span>{{ $statusInfo[1] }}
                    </span>
                </div>
                <h1 class="mt-3 text-3xl font-bold sm:text-4xl">{{ $ruangan->nama_ruang }}</h1>
                <p class="mt-3 flex items-center gap-2 text-sm text-slate-500">
                    <x-icon name="map-pin" class="size-4" /> {{ $ruangan->gedung }} / Lantai {{ $ruangan->lantai }} / Kampus A UNJ
                </p>

                <hr class="my-8 border-slate-200">

                <h2 class="text-lg font-bold">Fasilitas &amp; Kelengkapan Ruangan</h2>
                @if (empty($fasilitas))
                    <p class="mt-3 text-sm text-slate-500">Belum ada data fasilitas untuk ruangan ini.</p>
                @else
                    <ul class="mt-4 grid gap-3 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach ($fasilitas as $f)
                            <li class="flex items-center gap-3 rounded-lg border border-slate-200 bg-white px-4 py-3.5 text-sm">
                                <x-icon name="circle-check" class="size-4 shrink-0 text-brand-500" /> {{ $f }}
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            {{-- Kanan --}}
            <aside class="h-fit rounded-2xl border border-slate-200 bg-white p-7">
                <h2 class="text-lg font-bold">Spesifikasi &amp; Kapasitas</h2>
                <div class="mt-5 grid grid-cols-2 gap-3">
                    <div class="rounded-xl bg-slate-50 p-4">
                        <x-icon name="users" class="size-5 text-brand-500" />
                        <p class="mt-3 text-2xl font-bold">{{ $ruangan->kapasitas }} <span class="text-xs font-normal text-slate-500">orang</span></p>
                        <p class="mt-1 text-xs text-slate-500">Kapasitas Maksimal</p>
                    </div>
                    <div class="rounded-xl bg-slate-50 p-4">
                        <x-icon name="monitor" class="size-5 text-brand-500" />
                        <p class="mt-3 text-2xl font-bold">{{ $pcUnit }} <span class="text-xs font-normal text-slate-500">unit</span></p>
                        <p class="mt-1 text-xs text-slate-500">PC Unit</p>
                    </div>
                </div>

                <hr class="my-6 border-slate-200">

                <h2 class="text-base font-bold">Jadwal Penggunaan</h2>
                <form method="GET" class="mt-3 flex flex-wrap items-end gap-2">
                    <input type="hidden" name="jam_mulai" value="{{ $jamMulai }}">
                    <input type="hidden" name="jam_selesai" value="{{ $jamSelesai }}">
                    <label class="flex-1">
                        <span class="sr-only">Tanggal</span>
                        <input type="date" name="tanggal" value="{{ $slot['tanggal'] }}" class="h-9 w-full rounded-lg border border-slate-200 px-3 text-sm outline-none focus:border-brand-500">
                    </label>
                    <button class="h-9 rounded-lg border border-slate-200 px-3 text-xs font-medium hover:bg-slate-50">Tampilkan</button>
                </form>
                <p class="mt-2 flex items-center gap-2 text-xs text-slate-500">
                    <x-icon name="calendar" class="size-4" /> {{ Carbon::parse($slot['tanggal'])->translatedFormat('l, d F Y') }}
                </p>

                <ul class="mt-4 space-y-3">
                    @forelse ($jadwal as $j)
                        <li class="flex gap-4">
                            <div class="w-12 shrink-0 text-xs">
                                <p class="font-semibold">{{ substr($j->jam_mulai, 0, 5) }}</p>
                                <p class="text-slate-500">{{ substr($j->jam_selesai, 0, 5) }}</p>
                            </div>
                            <div @class([
                                'flex-1 rounded-lg border-l-[3px] px-4 py-2.5',
                                'border-amber-500 bg-amber-50' => $j->status === \App\Models\Peminjaman::STATUS_DIPINJAM,
                                'border-admin-600 bg-admin-50' => $j->status !== \App\Models\Peminjaman::STATUS_DIPINJAM,
                            ])>
                                <p class="line-clamp-2 text-sm">{{ $j->keperluan }}</p>
                                <p class="mt-0.5 text-xs {{ $j->status === \App\Models\Peminjaman::STATUS_DIPINJAM ? 'text-amber-700' : 'text-admin-700' }}">
                                    {{ $j->status === \App\Models\Peminjaman::STATUS_DIPINJAM ? 'Digunakan' : 'Terjadwal' }}
                                </p>
                            </div>
                        </li>
                    @empty
                        <li class="rounded-lg border-l-[3px] border-emerald-500 bg-emerald-50 px-4 py-3">
                            <p class="text-sm">Belum ada jadwal terisi</p>
                            <p class="mt-0.5 text-xs text-emerald-700">Semua jam dapat diajukan</p>
                        </li>
                    @endforelse
                </ul>
                <p class="mt-3 text-[11px] text-slate-500">Waktu ditampilkan dalam WIB. Pengajuan yang belum disetujui tidak ditampilkan.</p>

                <hr class="my-6 border-slate-200">

                <div class="rounded-xl bg-slate-50 p-4">
                    <p class="flex items-center gap-2 text-xs font-semibold"><x-icon name="info" class="size-4 text-slate-500" /> Catatan penggunaan</p>
                    <p class="mt-2 text-xs leading-5 text-slate-500">Ajukan minimal H-3 kerja sebelum kegiatan. Untuk acara di luar kelas, lampirkan surat izin (PDF, maks. 2 MB); keperluan kelas tidak memerlukan surat. Jaga kebersihan dan kembalikan kunci ke bagian laboratorium setelah selesai.</p>
                </div>

                @if ($statusSlot === 'Perbaikan')
                    <span class="mt-6 flex h-12 cursor-not-allowed items-center justify-center rounded-lg bg-slate-100 text-sm font-semibold text-slate-400">Ruangan Sedang Diperbaiki</span>
                @else
                    <a href="{{ route('peminjaman.create', ['jenis' => 'ruangan', 'ruangan_id' => $ruangan->id, ...$slotQuery]) }}"
                       @class([
                           'mt-6 flex h-12 items-center justify-center gap-2 rounded-lg text-sm font-semibold transition',
                           'bg-admin-600 text-white hover:bg-admin-700' => $statusSlot === 'Tersedia',
                           'border border-slate-200 text-slate-700 hover:bg-slate-50' => $statusSlot === 'Dipakai',
                       ])>
                        {{ $statusSlot === 'Tersedia' ? "Booking {$jamMulai}–{$jamSelesai}" : 'Ajukan Jadwal Lain' }}
                        <x-icon name="arrow-right" class="size-4" />
                    </a>
                @endif
                <p class="mt-3 text-center text-xs text-slate-500">Pengajuan menunggu persetujuan pengelola.</p>
            </aside>
        </div>
    </div>
@endsection
