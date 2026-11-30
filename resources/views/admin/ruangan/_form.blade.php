{{-- Field form ruangan (UC-10). $ruangan: Ruangan baru atau existing. --}}
@php
    use App\Models\Ruangan;

    $input = 'block h-11 w-full rounded-lg border bg-white px-4 text-sm outline-none transition placeholder:text-slate-400 focus:ring-4';
    $ok = 'border-slate-200 focus:border-admin-600 focus:ring-admin-100';
    $bad = 'border-red-400 focus:border-red-500 focus:ring-red-100';
    $cls = fn (string $field) => $input.' '.($errors->has($field) ? $bad : $ok);

    $fasilitasLama = old('fasilitas', implode("\n", $ruangan->fasilitas ?? []));
    $fasilitasLama = is_array($fasilitasLama) ? implode("\n", $fasilitasLama) : $fasilitasLama;
    $statusLama = old('status', $ruangan->status ?? Ruangan::STATUS_TERSEDIA);
@endphp

<div class="grid gap-5 sm:grid-cols-2">
    <div class="sm:col-span-2">
        <label for="nama_ruang" class="mb-2 block text-[13px] font-medium">Nama Ruangan <span class="text-red-500">*</span></label>
        <input id="nama_ruang" name="nama_ruang" type="text" required maxlength="255" value="{{ old('nama_ruang', $ruangan->nama_ruang) }}"
               placeholder="Contoh: Lab Komputer DSFD 301" class="{{ $cls('nama_ruang') }}" @error('nama_ruang') aria-invalid="true" @enderror>
        @error('nama_ruang') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="gedung" class="mb-2 block text-[13px] font-medium">Gedung <span class="text-red-500">*</span></label>
        <select id="gedung" name="gedung" required class="{{ $cls('gedung') }}">
            <option value="" disabled @selected(! old('gedung', $ruangan->gedung))>Pilih gedung</option>
            @foreach (config('siperta.gedung') as $gedung)
                <option value="{{ $gedung }}" @selected(old('gedung', $ruangan->gedung) === $gedung)>{{ $gedung }}</option>
            @endforeach
        </select>
        @error('gedung') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </div>

    <div class="grid grid-cols-2 gap-5">
        <div>
            <label for="lantai" class="mb-2 block text-[13px] font-medium">Lantai <span class="text-red-500">*</span></label>
            <input id="lantai" name="lantai" type="text" required maxlength="20" value="{{ old('lantai', $ruangan->lantai) }}"
                   placeholder="Contoh: 3" class="{{ $cls('lantai') }}">
            @error('lantai') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="kapasitas" class="mb-2 block text-[13px] font-medium">Kapasitas <span class="text-red-500">*</span></label>
            <input id="kapasitas" name="kapasitas" type="number" required min="1" max="10000" step="1" inputmode="numeric"
                   value="{{ old('kapasitas', $ruangan->kapasitas) }}" placeholder="Orang" class="{{ $cls('kapasitas') }}">
            @error('kapasitas') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        </div>
    </div>

    <div class="sm:col-span-2">
        <label for="fasilitas" class="mb-2 block text-[13px] font-medium">Fasilitas</label>
        <textarea id="fasilitas" name="fasilitas" rows="4"
                  placeholder="Satu fasilitas per baris, contoh:&#10;40 unit PC&#10;Proyektor&#10;AC"
                  @class([
                      'block w-full rounded-lg border bg-white px-4 py-3 text-sm outline-none transition placeholder:text-slate-400 focus:ring-4',
                      $bad => $errors->has('fasilitas') || $errors->has('fasilitas.*'),
                      $ok => ! ($errors->has('fasilitas') || $errors->has('fasilitas.*')),
                  ])>{{ $fasilitasLama }}</textarea>
        <p class="mt-1.5 text-xs text-slate-500">Tulis satu item per baris. Maksimal 30 item.</p>
        @error('fasilitas') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
        @if ($errors->has('fasilitas.*'))
            <p class="mt-1.5 text-xs text-red-600">{{ $errors->first('fasilitas.*') }}</p>
        @endif
    </div>

    <fieldset class="sm:col-span-2">
        <legend class="mb-2 block text-[13px] font-medium">Status Ketersediaan <span class="text-red-500">*</span></legend>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach ([
                Ruangan::STATUS_TERSEDIA => ['Tersedia', 'Ruangan dapat diajukan untuk dipinjam.', 'circle-check', 'has-checked:border-emerald-500 has-checked:bg-emerald-50'],
                Ruangan::STATUS_PERBAIKAN => ['Perbaikan', 'Ruangan sementara tidak dapat dipinjam.', 'wrench', 'has-checked:border-red-400 has-checked:bg-red-50'],
            ] as $value => [$label, $desc, $icon, $checked])
                <label class="flex cursor-pointer gap-3 rounded-lg border border-slate-200 p-4 transition hover:bg-slate-50 {{ $checked }}">
                    <input type="radio" name="status" value="{{ $value }}" class="mt-0.5 accent-admin-600" @checked($statusLama === $value)>
                    <span>
                        <span class="flex items-center gap-1.5 text-sm font-semibold"><x-icon :name="$icon" class="size-4" /> {{ $label }}</span>
                        <span class="mt-1 block text-xs text-slate-500">{{ $desc }}</span>
                    </span>
                </label>
            @endforeach
        </div>
        @error('status') <p class="mt-1.5 text-xs text-red-600">{{ $message }}</p> @enderror
    </fieldset>
</div>
