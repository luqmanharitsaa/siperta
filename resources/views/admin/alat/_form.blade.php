{{-- Field form alat (UC-09). $alat: Alat baru atau existing. $kategoris: daftar kategori yang sudah ada. --}}
@php
    $input = 'block h-11 w-full rounded-lg border bg-white px-4 text-sm outline-none transition placeholder:text-slate-400 focus:ring-4';
    $ok = 'border-slate-200 focus:border-admin-600 focus:ring-admin-100';
    $bad = 'border-red-400 focus:border-red-500 focus:ring-red-100';
    $cls = fn (string $field) => $input.' '.($errors->has($field) ? $bad : $ok);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="nama_alat" class="mb-2 block text-[13px] font-medium">Nama Alat <span class="text-red-500">*</span></label>
        <input id="nama_alat" name="nama_alat" type="text" required maxlength="255" value="{{ old('nama_alat', $alat->nama_alat) }}"
               placeholder="Contoh: Osiloskop Digital Rigol DS1054Z" class="{{ $cls('nama_alat') }}">
        @error('nama_alat') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="kategori" class="mb-2 block text-[13px] font-medium">Kategori <span class="text-red-500">*</span></label>
        <input id="kategori" name="kategori" type="text" required maxlength="100" list="kategori-list" autocomplete="off"
               value="{{ old('kategori', $alat->kategori) }}" placeholder="Pilih atau ketik kategori baru" class="{{ $cls('kategori') }}">
        <datalist id="kategori-list">
            @foreach ($kategoris as $kategori)
                <option value="{{ $kategori }}"></option>
            @endforeach
        </datalist>
        @error('kategori') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    {{-- Stok per kondisi. Hanya Stok Baik yang bisa dipinjam; kondisi ringkasan dihitung otomatis. --}}
    <fieldset class="sm:col-span-2 rounded-lg border border-slate-200 p-4">
        <legend class="px-1 text-[13px] font-medium">Jumlah Stok per Kondisi <span class="text-red-500">*</span></legend>
        <div class="grid gap-4 sm:grid-cols-3">
            @foreach ([
                'jumlah_stok' => ['Stok Baik (Tersedia)', 'Bisa dipinjam', 'text-emerald-700'],
                'stok_perlu_kalibrasi' => ['Stok Perlu Kalibrasi', 'Tidak bisa dipinjam', 'text-amber-700'],
                'stok_rusak' => ['Stok Rusak', 'Tidak bisa dipinjam', 'text-red-600'],
            ] as $field => [$label, $hint, $tone])
                <div>
                    <label for="{{ $field }}" class="mb-1.5 block text-[13px] font-semibold {{ $tone }}">{{ $label }}</label>
                    <input id="{{ $field }}" name="{{ $field }}" type="number" required min="0" max="100000" step="1" inputmode="numeric"
                           value="{{ old($field, $alat->{$field} ?? 0) }}" placeholder="0" class="{{ $cls($field) }}">
                    <p class="mt-1 text-[11px] text-slate-500">{{ $hint }}</p>
                    @error($field) <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-xs text-slate-500">Bilangan bulat minimal 0. Total unit = baik + perlu kalibrasi + rusak. Kondisi ringkasan alat dihitung otomatis dari rincian ini.</p>
    </fieldset>
    <div class="sm:col-span-2">
        <label for="spesifikasi" class="mb-2 block text-[13px] font-medium">Spesifikasi</label>
        <textarea id="spesifikasi" name="spesifikasi" rows="4" maxlength="5000" placeholder="Contoh: 4 kanal, 50 MHz, 1 GSa/s"
                  @class([
                      'block w-full rounded-lg border bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:ring-4',
                      $bad => $errors->has('spesifikasi'),
                      $ok => ! $errors->has('spesifikasi'),
                  ])>{{ old('spesifikasi', $alat->spesifikasi) }}</textarea>
        @error('spesifikasi') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2">
        <label for="status_kalibrasi" class="mb-2 block text-[13px] font-medium">Status Kalibrasi</label>
        <input id="status_kalibrasi" name="status_kalibrasi" type="text" maxlength="255" value="{{ old('status_kalibrasi', $alat->status_kalibrasi) }}"
               placeholder="Contoh: Terkalibrasi (Jan 2026)" class="{{ $cls('status_kalibrasi') }}">
        @error('status_kalibrasi') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>
</div>
