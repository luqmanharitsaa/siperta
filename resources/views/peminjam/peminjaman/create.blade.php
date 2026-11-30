@extends('layouts.peminjam')

{{-- UC-04 & UC-05. Acuan Figma: FORMULIR (2003:7554) --}}
@section('title', 'Formulir Peminjaman')
@section('nav', $jenis === 'alat' ? 'alat' : 'ruangan')

@php
    use App\Http\Requests\Peminjam\PeminjamanRequest;
    use App\Models\Peminjaman;
    use App\Models\Ruangan;

    $user = auth()->user();
    $isAlat = $jenis === 'alat';
    $input = 'block h-12 w-full rounded-lg border bg-white px-4 text-sm outline-none transition placeholder:text-slate-400 focus:ring-4';
    $ok = 'border-slate-200 focus:border-brand-500 focus:ring-brand-100';
    $bad = 'border-red-400 focus:border-red-500 focus:ring-red-100';
    $cls = fn (string $f) => $input.' '.($errors->has($f) ? $bad : $ok);
    $label = 'mb-2 block text-sm font-medium text-slate-900';
    $saran = session('saran_ruangan', []);
    $tab = 'flex flex-1 items-center justify-center gap-2 rounded-lg px-4 py-2.5 text-sm font-semibold transition';
    $batalUrl = $isAlat ? route('katalog.alat') : route('katalog.ruangan');
    $kategoriLama = old('kategori_kegiatan');
    $suratTampil = Peminjaman::wajibSuratIzin($jenis, $kategoriLama);
@endphp

@section('content')
    <div class="mx-auto max-w-[680px] px-5 py-10">
        <form method="POST" action="{{ route('peminjaman.store') }}" enctype="multipart/form-data" novalidate
              class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-[0_20px_40px_rgba(15,23,42,0.08)]">
            @csrf
            <input type="hidden" name="jenis" value="{{ $jenis }}">

            {{-- Header --}}
            <div class="flex items-start justify-between gap-4 border-b border-slate-200 px-6 py-5">
                <div>
                    <h1 class="text-lg font-bold">Formulir Peminjaman Ruangan &amp; Alat</h1>
                    <p class="mt-0.5 text-xs text-slate-500">Lengkapi data kegiatan dan unggah surat permohonan resmi.</p>
                </div>
                <a href="{{ $batalUrl }}" class="flex size-8 items-center justify-center rounded-full bg-slate-100 text-slate-600 hover:bg-slate-200" aria-label="Tutup formulir">
                    <x-icon name="x" class="size-4" />
                </a>
            </div>

            <div class="space-y-5 px-6 py-6">
                @if ($errors->any())
                    <div class="flex items-start gap-2 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                        <x-icon name="circle-alert" class="mt-0.5 size-4 shrink-0" />
                        <span>Pengajuan belum terkirim. Periksa {{ $errors->count() }} isian yang ditandai merah.{{ $suratTampil ? ' Pilih ulang file surat izin sebelum mengirim.' : '' }}</span>
                    </div>
                @endif

                {{-- Jenis --}}
                <div class="flex gap-2 rounded-xl bg-slate-100 p-1" role="tablist" aria-label="Jenis peminjaman">
                    <a href="{{ route('peminjaman.create', ['jenis' => 'ruangan', 'ruangan_id' => $prefill['ruangan_id'], 'tanggal' => $prefill['tanggal_pinjam'], 'jam_mulai' => $prefill['jam_mulai'], 'jam_selesai' => $prefill['jam_selesai']]) }}"
                       role="tab" aria-selected="{{ $isAlat ? 'false' : 'true' }}"
                       @class([$tab, 'bg-white text-slate-900 shadow-sm' => ! $isAlat, 'text-slate-500 hover:text-slate-900' => $isAlat])>
                        <x-icon name="building" class="size-4" /> Ruangan
                    </a>
                    <a href="{{ route('peminjaman.create', ['jenis' => 'alat', 'alat_id' => $prefill['alat_id']]) }}"
                       role="tab" aria-selected="{{ $isAlat ? 'true' : 'false' }}"
                       @class([$tab, 'bg-white text-slate-900 shadow-sm' => $isAlat, 'text-slate-500 hover:text-slate-900' => ! $isAlat])>
                        <x-icon name="package" class="size-4" /> Alat
                    </a>
                </div>

                {{-- Identitas (dari akun yang login) --}}
                <div>
                    <p class="{{ $label }}">Nama Peminjam - {{ $user->isAdmin() ? 'NIP' : 'NIM' }}</p>
                    <div class="flex items-center gap-3 rounded-lg bg-slate-50 px-4 py-3 text-sm">
                        <x-icon name="user" class="size-4 text-slate-500" />
                        <span class="font-medium">{{ $user->nama }} - {{ $user->nim_nip }}</span>
                        @if ($user->prodi_organisasi)
                            <span class="truncate text-slate-500">· {{ $user->prodi_organisasi }}</span>
                        @endif
                    </div>
                </div>

                @if ($isAlat)
                    {{-- ===== Mode Alat (UC-04) ===== --}}
                    <div>
                        <label for="alat_id" class="{{ $label }}">Alat yang Dipinjam <span class="text-red-500">*</span></label>
                        <select id="alat_id" name="alat_id" required data-stok-source class="{{ $cls('alat_id') }}">
                            <option value="" disabled @selected(! old('alat_id', $prefill['alat_id']))>Pilih alat</option>
                            @foreach ($alats as $a)
                                @php $bisa = $a->bisaDipinjam(); @endphp
                                <option value="{{ $a->id }}" data-stok="{{ $a->jumlah_stok }}" @disabled(! $bisa)
                                        @selected((int) old('alat_id', $prefill['alat_id']) === $a->id)>
                                    {{ $a->nama_alat }} — {{ $bisa ? "stok {$a->jumlah_stok} unit" : ($a->jumlah_stok <= 0 ? 'Habis' : 'Rusak') }}
                                </option>
                            @endforeach
                        </select>
                        @error('alat_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="jumlah_pinjam" class="{{ $label }}">Jumlah Pinjam <span class="text-red-500">*</span></label>
                        <input id="jumlah_pinjam" name="jumlah_pinjam" type="number" required min="1" step="1" inputmode="numeric" data-stok-target
                               value="{{ old('jumlah_pinjam', 1) }}" class="{{ $cls('jumlah_pinjam') }}">
                        <p class="mt-1.5 text-xs text-slate-500" data-stok-hint>Minimal 1 unit, maksimal sesuai stok tersedia.</p>
                        @error('jumlah_pinjam') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-2">
                        <div>
                            <label for="tanggal_pinjam" class="{{ $label }}">Tanggal Pinjam <span class="text-red-500">*</span></label>
                            <input id="tanggal_pinjam" name="tanggal_pinjam" type="date" required min="{{ today()->toDateString() }}"
                                   value="{{ old('tanggal_pinjam', $prefill['tanggal_pinjam']) }}" class="{{ $cls('tanggal_pinjam') }}">
                            @error('tanggal_pinjam') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="tanggal_kembali" class="{{ $label }}">Tanggal Kembali <span class="text-red-500">*</span></label>
                            <input id="tanggal_kembali" name="tanggal_kembali" type="date" required min="{{ today()->toDateString() }}"
                                   value="{{ old('tanggal_kembali', $prefill['tanggal_pinjam']) }}" class="{{ $cls('tanggal_kembali') }}">
                            @error('tanggal_kembali') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                @else
                    {{-- ===== Mode Ruangan (UC-05) ===== --}}
                    <div>
                        <label for="ruangan_id" class="{{ $label }}">Ruangan <span class="text-red-500">*</span></label>
                        <select id="ruangan_id" name="ruangan_id" required class="{{ $cls('ruangan_id') }}">
                            <option value="" disabled @selected(! old('ruangan_id', $prefill['ruangan_id']))>Pilih ruangan</option>
                            @foreach ($ruangans->groupBy('gedung') as $gedung => $daftar)
                                <optgroup label="{{ $gedung }}">
                                    @foreach ($daftar as $r)
                                        <option value="{{ $r->id }}" @disabled($r->status === Ruangan::STATUS_PERBAIKAN)
                                                @selected((int) old('ruangan_id', $prefill['ruangan_id']) === $r->id)>
                                            {{ $r->nama_ruang }} (Lantai {{ $r->lantai }}, {{ $r->kapasitas }} orang){{ $r->status === Ruangan::STATUS_PERBAIKAN ? ' — Perbaikan' : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('ruangan_id') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid gap-5 sm:grid-cols-3">
                        <div>
                            <label for="tanggal_pinjam" class="{{ $label }}">Tanggal <span class="text-red-500">*</span></label>
                            <input id="tanggal_pinjam" name="tanggal_pinjam" type="date" required min="{{ today()->toDateString() }}"
                                   value="{{ old('tanggal_pinjam', $prefill['tanggal_pinjam']) }}" class="{{ $cls('tanggal_pinjam') }}">
                        </div>
                        <div>
                            <label for="jam_mulai" class="{{ $label }}">Jam Mulai <span class="text-red-500">*</span></label>
                            <input id="jam_mulai" name="jam_mulai" type="time" required step="900"
                                   value="{{ old('jam_mulai', $prefill['jam_mulai']) }}" class="{{ $cls('jam_mulai') }}">
                        </div>
                        <div>
                            <label for="jam_selesai" class="{{ $label }}">Jam Selesai <span class="text-red-500">*</span></label>
                            <input id="jam_selesai" name="jam_selesai" type="time" required step="900"
                                   value="{{ old('jam_selesai', $prefill['jam_selesai']) }}" class="{{ $cls('jam_selesai') }}">
                        </div>
                    </div>
                    @foreach (['tanggal_pinjam', 'jam_mulai', 'jam_selesai'] as $f)
                        @error($f) <p class="-mt-3 text-xs text-red-600">{{ $message }}</p> @enderror
                    @endforeach

                    @if (! empty($saran))
                        <div class="rounded-xl border border-amber-200 bg-amber-50 p-4">
                            <p class="flex items-center gap-2 text-sm font-semibold text-amber-800">
                                <x-icon name="info" class="size-4" /> Ruangan lain yang kosong pada jam tersebut
                            </p>
                            <ul class="mt-3 grid gap-2 sm:grid-cols-2">
                                @foreach ($saran as $s)
                                    <li>
                                        <a href="{{ route('peminjaman.create', ['jenis' => 'ruangan', 'ruangan_id' => $s['id'], 'tanggal' => old('tanggal_pinjam'), 'jam_mulai' => old('jam_mulai'), 'jam_selesai' => old('jam_selesai')]) }}"
                                           class="block rounded-lg border border-amber-200 bg-white px-3 py-2.5 hover:border-brand-500">
                                            <span class="block text-sm font-semibold text-slate-900">{{ $s['nama'] }}</span>
                                            <span class="block text-xs text-slate-500">{{ $s['lokasi'] }} · {{ $s['kapasitas'] }} orang</span>
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                @endif

                {{-- Kategori kegiatan: menentukan apakah surat izin wajib (hanya ruangan + acara lain) --}}
                <div>
                    <label for="kategori_kegiatan" class="{{ $label }}">Jenis / Kategori Kegiatan <span class="text-red-500">*</span></label>
                    <select id="kategori_kegiatan" name="kategori_kegiatan" required data-kategori-kegiatan class="{{ $cls('kategori_kegiatan') }}">
                        <option value="" disabled @selected(! $kategoriLama)>Pilih kategori kegiatan</option>
                        @foreach (Peminjaman::KATEGORI_KEGIATAN as $value => $text)
                            <option value="{{ $value }}" @selected($kategoriLama === $value)>{{ $text }}</option>
                        @endforeach
                    </select>
                    <p class="mt-1.5 text-xs text-slate-500">
                        {{ $isAlat
                            ? 'Peminjaman alat tidak memerlukan surat izin.'
                            : 'Surat izin PDF hanya diperlukan untuk acara atau kegiatan di luar kelas.' }}
                    </p>
                    @error('kategori_kegiatan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="keperluan" class="{{ $label }}">Nama Kegiatan / Keperluan <span class="text-red-500">*</span></label>
                    <textarea id="keperluan" name="keperluan" rows="3" required maxlength="2000"
                              placeholder="{{ $isAlat ? 'Contoh: Praktikum Elektronika Dasar kelas PTIK 2024' : 'Contoh: Workshop Pemrograman Web UKM Komputer' }}"
                              @class(['block w-full rounded-lg border bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:ring-4', $bad => $errors->has('keperluan'), $ok => ! $errors->has('keperluan')])>{{ old('keperluan') }}</textarea>
                    @error('keperluan') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>

                {{-- Surat izin: tidak dirender sama sekali di tab Alat. Di tab Ruangan hanya tampil untuk "Acara Lain".
                     Saat disembunyikan, input di-disable agar file tidak ikut terkirim. Server tetap menerapkan aturan yang sama. --}}
                @unless ($isAlat)
                    <div data-surat-wrapper @class(['hidden' => ! $suratTampil])>
                        <p class="{{ $label }}">Surat Izin atau Proposal Kegiatan (PDF) <span class="text-red-500">*</span></p>
                        <label for="surat_izin" data-dropzone
                               @class([
                                   'flex cursor-pointer flex-col items-center rounded-xl border-2 border-dashed px-6 py-6 text-center transition hover:bg-slate-100',
                                   'border-red-300 bg-red-50/50' => $errors->has('surat_izin'),
                                   'border-slate-300 bg-slate-50' => ! $errors->has('surat_izin'),
                               ])>
                            <x-icon name="upload-cloud" class="size-6 text-slate-700" />
                            <span class="mt-2 text-sm font-medium" data-dropzone-label>Klik atau seret file PDF ke sini (Maksimal 2MB)</span>
                            <span class="mt-1 text-xs text-slate-500">Wajib untuk kegiatan di luar kelas. File surat harus bertanda tangan Pembina/Kajur</span>
                            <input id="surat_izin" name="surat_izin" type="file" accept="application/pdf,.pdf"
                                   data-max-kb="{{ PeminjamanRequest::SURAT_MAX_KB }}" class="sr-only"
                                   @required($suratTampil) @disabled(! $suratTampil)>
                        </label>
                        <p class="mt-1.5 hidden text-xs text-red-600" data-dropzone-error></p>
                        @error('surat_izin') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
                    </div>
                @endunless
            </div>
            {{-- Footer --}}
            <div class="flex flex-wrap justify-end gap-3 border-t border-slate-200 px-6 py-4">
                <a href="{{ $batalUrl }}" class="rounded-lg border border-slate-200 px-5 py-2.5 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</a>
                <button type="submit" class="inline-flex items-center gap-2 rounded-lg bg-brand-500 px-6 py-2.5 text-sm font-semibold text-white hover:bg-brand-600">
                    <x-icon name="send" class="size-4" /> Kirim Permohonan Peminjaman
                </button>
            </div>
        </form>
    </div>
@endsection
