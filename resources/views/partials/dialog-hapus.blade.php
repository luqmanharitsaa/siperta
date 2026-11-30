{{--
    Dialog konfirmasi hapus yang dipakai ulang.
    Pemicu: <button data-dialog-open="{{ $id }}" data-dialog-action="URL DELETE" data-dialog-text="nama item">
    Variabel: $id (wajib), $judul, $pesanAwal & $pesanAkhir (teks sebelum & sesudah nama item).
--}}
<dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title"
        class="m-auto w-[calc(100%-2rem)] max-w-md rounded-2xl p-0 shadow-xl backdrop:bg-slate-900/50">
    <div class="p-6">
        <div class="flex items-start gap-4">
            <span class="flex size-11 shrink-0 items-center justify-center rounded-full bg-red-50 text-red-600">
                <x-icon name="triangle-alert" class="size-5" />
            </span>
            <div>
                <h2 id="{{ $id }}-title" class="text-base font-bold">{{ $judul ?? 'Hapus data?' }}</h2>
                <p class="mt-1 text-sm text-slate-600">
                    {{ $pesanAwal ?? 'Data' }} <strong data-dialog-text-target></strong> {{ $pesanAkhir ?? 'akan dihapus permanen dan tidak dapat dipulihkan.' }}
                </p>
            </div>
        </div>
        <form method="POST" data-dialog-form class="mt-6 flex justify-end gap-3">
            @csrf
            @method('DELETE')
            <button type="button" data-dialog-close class="rounded-lg border border-slate-200 px-4 py-2 text-sm font-medium text-slate-700 hover:bg-slate-50">Batal</button>
            <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">Ya, hapus</button>
        </form>
    </div>
</dialog>
