@extends('layouts.admin')

{{-- UC-07 detail. Acuan Figma: menunggu verif (2003:11877) & Detail Penolakan (2003:11855) --}}
@section('title', 'Detail '.$p->kode_booking)
@section('nav', 'verifikasi')
@section('breadcrumb', 'Verifikasi / '.$p->kode_booking)

@php
    use App\Models\Peminjaman;

    $menunggu = $p->status === Peminjaman::STATUS_MENUNGGU;
    $bisaSerah = $p->isAlat() && $p->status === Peminjaman::STATUS_DISETUJUI;
    $row = 'grid gap-1 sm:grid-cols-[160px_1fr] py-3';
    $dt = 'text-[13px] text-slate-500';
    $dd = 'text-sm font-medium text-slate-900';
@endphp

@section('content')
    <a href="{{ route('admin.verifikasi.index') }}" class="inline-flex items-center gap-1.5 text-[13px] font-medium text-slate-500 hover:text-slate-900">
        <x-icon name="arrow-left" class="size-4" /> Kembali ke daftar verifikasi
    </a>

    <div class="mt-3 flex flex-wrap items-center gap-3">
        <h1 class="text-[28px] leading-9 font-bold">Detail Pengajuan {{ $p->isAlat() ? 'Alat' : 'Ruangan' }}</h1>
        <x-status-badge :status="$p->status" />
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-[1fr_380px]">
        {{-- Rincian --}}
        <section class="rounded-xl border border-slate-200 bg-white p-6">
            <dl class="divide-y divide-slate-100">
                <div class="{{ $row }}"><dt class="{{ $dt }}">ID Peminjaman</dt><dd class="text-sm font-bold">{{ $p->kode_booking }}</dd></div>
                <div class="{{ $row }}"><dt class="{{ $dt }}">Fasilitas</dt><dd class="{{ $dd }}">{{ $p->namaFasilitas() }} <span class="font-normal text-slate-500">· {{ $p->lokasiFasilitas() }}</span></dd></div>
                @if ($p->isAlat())
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Stok alat saat ini</dt><dd class="{{ $dd }}">{{ $p->alat?->jumlah_stok ?? '-' }} unit</dd></div>
                @endif
                <div class="{{ $row }}"><dt class="{{ $dt }}">Kategori kegiatan</dt><dd><x-kategori-badge :peminjaman="$p" class="text-xs" /></dd></div>
                <div class="{{ $row }}"><dt class="{{ $dt }}">Kegiatan</dt><dd class="{{ $dd }} whitespace-pre-line">{{ $p->keperluan }}</dd></div>
                <div class="{{ $row }}"><dt class="{{ $dt }}">Peminjam</dt><dd class="{{ $dd }}">{{ $p->user?->nama }} ({{ $p->user?->nim_nip }})<span class="block text-xs font-normal text-slate-500">{{ $p->user?->prodi_organisasi }} · {{ $p->user?->email }}</span></dd></div>
                <div class="{{ $row }}"><dt class="{{ $dt }}">Tanggal &amp; Waktu</dt><dd class="{{ $dd }}">{{ $p->labelJadwal('d F Y') }}</dd></div>
                <div class="{{ $row }}"><dt class="{{ $dt }}">Diajukan</dt><dd class="{{ $dd }}">{{ $p->created_at->translatedFormat('d F Y, H:i') }} WIB</dd></div>
                @if ($p->verifikator)
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Diverifikasi oleh</dt><dd class="{{ $dd }}">{{ $p->verifikator->nama }} · {{ $p->updated_at->translatedFormat('d F Y, H:i') }} WIB</dd></div>
                @elseif ($p->isOtomatis())
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Diverifikasi oleh</dt><dd class="{{ $dd }}"><span class="inline-flex items-center gap-1.5 rounded-md bg-emerald-50 px-2 py-1 text-xs font-semibold text-emerald-700"><x-icon name="circle-check" class="size-3.5" /> Disetujui Otomatis oleh Sistem</span> <span class="ml-1 text-xs font-normal text-slate-500">· {{ $p->created_at->translatedFormat('d F Y, H:i') }} WIB</span></dd></div>
                @endif
                @if ($p->waktu_kembali_aktual)
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Dikembalikan</dt><dd class="{{ $dd }}">{{ $p->waktu_kembali_aktual->translatedFormat('d F Y, H:i') }} WIB @if ($p->is_terlambat)<span class="ml-1 rounded bg-red-50 px-1.5 py-0.5 text-[11px] font-semibold text-red-600">Terlambat</span>@endif</dd></div>
                @endif
                @if ($p->catatan_pengembalian)
                    <div class="{{ $row }}"><dt class="{{ $dt }}">Catatan pengembalian</dt><dd class="{{ $dd }}">{{ $p->catatan_pengembalian }}</dd></div>
                @endif
                <div class="{{ $row }}">
                    <dt class="{{ $dt }}">Surat izin</dt>
                    <dd><x-surat-izin :peminjaman="$p" variant="full" /></dd>
                </div>
            </dl>

            @if ($p->status === Peminjaman::STATUS_DITOLAK && $p->alasan_penolakan)
                <div class="mt-4 rounded-xl border border-red-200 bg-red-50 p-5">
                    <p class="text-sm font-bold text-slate-900">Alasan Penolakan dari Admin</p>
                    <p class="mt-2 text-sm whitespace-pre-line text-slate-600">{{ $p->alasan_penolakan }}</p>
                </div>
            @endif
        </section>

        {{-- Aksi --}}
        <aside class="space-y-4">
            @if ($menunggu)
                @if ($bentrok->isNotEmpty())
                    <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                        <p class="flex items-center gap-2 font-semibold"><x-icon name="triangle-alert" class="size-4" /> Jadwal bentrok</p>
                        <ul class="mt-2 space-y-1 text-xs">
                            @foreach ($bentrok as $b)
                                <li>{{ $b->kode_booking }} · {{ substr($b->jam_mulai, 0, 5) }}–{{ substr($b->jam_selesai, 0, 5) }} · {{ $b->user?->nama }} ({{ $b->status }})</li>
                            @endforeach
                        </ul>
                        <p class="mt-2 text-xs">Pengajuan ini tidak dapat disetujui. Tolak dengan alasan yang jelas.</p>
                    </div>
                @endif

                <form method="POST" action="{{ route('admin.verifikasi.setujui', $p) }}" class="rounded-xl border border-slate-200 bg-white p-5">
                    @csrf
                    <p class="text-sm font-bold">Setujui pengajuan</p>
                    <p class="mt-1 text-xs text-slate-500">
                        {{ $p->isAlat()
                            ? "Stok {$p->alat?->nama_alat} akan dikurangi {$p->jumlah_pinjam} unit."
                            : 'Slot ruangan akan dikunci dan tidak bisa dipakai pengajuan lain.' }}
                    </p>
                    <button type="submit" @disabled($bentrok->isNotEmpty())
                            class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg bg-emerald-600 py-2.5 text-sm font-semibold text-white hover:bg-emerald-700 disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-400">
                        <x-icon name="circle-check" class="size-4" /> Setujui
                    </button>
                </form>

                <form method="POST" action="{{ route('admin.verifikasi.tolak', $p) }}" class="rounded-xl border border-slate-200 bg-white p-5" novalidate>
                    @csrf
                    <label for="alasan_penolakan" class="text-sm font-bold">Tolak pengajuan</label>
                    <p class="mt-1 text-xs text-slate-500">Alasan akan ditampilkan ke peminjam.</p>
                    <textarea id="alasan_penolakan" name="alasan_penolakan" rows="4" required maxlength="1000"
                              placeholder="Contoh: Jadwal bentrok dengan agenda resmi fakultas, silakan ajukan di jam lain."
                              @class(['mt-3 block w-full rounded-lg border px-3 py-2.5 text-sm outline-none focus:ring-4',
                                  'border-red-400 focus:ring-red-100' => $errors->has('alasan_penolakan'),
                                  'border-slate-200 focus:border-admin-600 focus:ring-admin-100' => ! $errors->has('alasan_penolakan')])>{{ old('alasan_penolakan') }}</textarea>
                    @error('alasan_penolakan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    <button type="submit" class="mt-3 flex w-full items-center justify-center gap-2 rounded-lg border border-red-200 py-2.5 text-sm font-semibold text-red-600 hover:bg-red-50">
                        <x-icon name="circle-x" class="size-4" /> Tolak
                    </button>
                </form>
            @elseif ($bisaSerah)
                <form method="POST" action="{{ route('admin.verifikasi.serahkan', $p) }}" class="rounded-xl border border-slate-200 bg-white p-5">
                    @csrf
                    <p class="text-sm font-bold">Serahkan alat</p>
                    <p class="mt-1 text-xs text-slate-500">Tekan setelah peminjam mengambil {{ $p->jumlah_pinjam }} unit {{ $p->alat?->nama_alat }}. Status berubah menjadi Dipinjam.</p>
                    <button type="submit" class="mt-4 flex w-full items-center justify-center gap-2 rounded-lg bg-admin-600 py-2.5 text-sm font-semibold text-white hover:bg-admin-700">
                        <x-icon name="hand" class="size-4" /> Serahkan Alat
                    </button>
                </form>
            @elseif ($p->isAlat() && $p->status === Peminjaman::STATUS_DIPINJAM)
                <a href="{{ route('admin.pengembalian.create', $p) }}" class="flex items-center justify-center gap-2 rounded-xl bg-admin-600 px-5 py-3 text-sm font-semibold text-white hover:bg-admin-700">
                    <x-icon name="package-check" class="size-4" /> Catat Pengembalian
                </a>
            @else
                <div class="rounded-xl border border-slate-200 bg-white p-5 text-sm text-slate-500">
                    Pengajuan ini sudah diproses. Tidak ada aksi lanjutan.
                </div>
            @endif
        </aside>
    </div>
@endsection
