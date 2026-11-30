// Tombol tampil/sembunyikan password: <button data-toggle-password="id-input">
document.addEventListener('click', (event) => {
    const button = event.target.closest('[data-toggle-password]');
    if (!button) return;

    const input = document.getElementById(button.dataset.togglePassword);
    if (!input) return;

    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    button.setAttribute('aria-label', show ? 'Sembunyikan password' : 'Tampilkan password');
    button.querySelector('[data-icon="show"]')?.classList.toggle('hidden', show);
    button.querySelector('[data-icon="hide"]')?.classList.toggle('hidden', !show);
});

// Toggle elemen: <button data-toggle-target="#a,#b">. Kelas yang di-toggle diambil dari
// data-toggle-class pada elemen target (default: "hidden").
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-toggle-target]');
    if (!trigger) return;

    document.querySelectorAll(trigger.dataset.toggleTarget).forEach((target) => {
        target.classList.toggle(target.dataset.toggleClass || 'hidden');
    });

    if (trigger.hasAttribute('aria-expanded')) {
        trigger.setAttribute('aria-expanded', String(trigger.getAttribute('aria-expanded') !== 'true'));
    }
});

// Accordion FAQ: <div data-accordion> berisi <button data-accordion-trigger aria-controls="panel-id">.
// Hanya satu panel terbuka pada satu waktu.
document.addEventListener('click', (event) => {
    const trigger = event.target.closest('[data-accordion-trigger]');
    if (!trigger) return;

    const root = trigger.closest('[data-accordion]');
    const willOpen = trigger.getAttribute('aria-expanded') !== 'true';

    root?.querySelectorAll('[data-accordion-trigger]').forEach((other) => {
        const open = other === trigger && willOpen;
        other.setAttribute('aria-expanded', String(open));
        document.getElementById(other.getAttribute('aria-controls'))?.toggleAttribute('hidden', !open);
    });
});

// Dialog konfirmasi: <button data-dialog-open="dialog-id"> dan <button data-dialog-close>.
document.addEventListener('click', (event) => {
    const opener = event.target.closest('[data-dialog-open]');
    if (opener) {
        const dialog = document.getElementById(opener.dataset.dialogOpen);
        if (!dialog) return;

        // Opsional: isi action form dan teks konfirmasi dari tombol pemicu.
        const form = dialog.querySelector('[data-dialog-form]');
        if (form && opener.dataset.dialogAction) form.action = opener.dataset.dialogAction;
        const text = dialog.querySelector('[data-dialog-text-target]');
        if (text) text.textContent = opener.dataset.dialogText ?? '';

        dialog.showModal();
        return;
    }

    const closer = event.target.closest('[data-dialog-close]');
    if (closer) {
        closer.closest('dialog')?.close();
        return;
    }

    // Klik di luar kotak dialog (area backdrop) menutup dialog.
    if (event.target instanceof HTMLDialogElement) {
        event.target.close();
    }
});

// Formulir peminjaman alat: batas maksimal jumlah_pinjam mengikuti stok alat terpilih.
// Validasi final tetap di server; ini hanya bantuan agar user tahu batasnya.
const stokSource = document.querySelector('[data-stok-source]');
const stokTarget = document.querySelector('[data-stok-target]');
const stokHint = document.querySelector('[data-stok-hint]');
const syncStok = () => {
    const option = stokSource?.selectedOptions[0];
    const stok = Number(option?.dataset.stok ?? 0);
    if (!stokTarget || !stok) return;
    stokTarget.max = String(stok);
    if (stokHint) stokHint.textContent = `Minimal 1 unit, maksimal ${stok} unit (stok tersedia).`;
};
stokSource?.addEventListener('change', syncStok);
syncStok();

// Dropzone surat izin: tampilkan nama file, cek tipe & ukuran di browser, dan dukung drag & drop.
document.querySelectorAll('[data-dropzone]').forEach((zone) => {
    const input = zone.querySelector('input[type="file"]');
    const label = zone.querySelector('[data-dropzone-label]');
    const error = zone.parentElement.querySelector('[data-dropzone-error]');
    const defaultText = label.textContent;
    const maxKb = Number(input.dataset.maxKb || 2048);

    const check = () => {
        const file = input.files[0];
        let message = '';
        if (file && !/\.pdf$/i.test(file.name)) message = 'File harus berformat PDF (.pdf).';
        else if (file && file.size > maxKb * 1024) message = `Ukuran file ${(file.size / 1048576).toFixed(2)} MB melebihi batas 2 MB.`;

        if (message) input.value = '';
        label.textContent = input.files[0] ? `${input.files[0].name} (${(input.files[0].size / 1024).toFixed(0)} KB)` : defaultText;
        if (error) {
            error.textContent = message;
            error.classList.toggle('hidden', !message);
        }
    };

    input.addEventListener('change', check);
    ['dragenter', 'dragover'].forEach((type) => zone.addEventListener(type, (e) => {
        e.preventDefault();
        zone.classList.add('border-brand-500');
    }));
    ['dragleave', 'drop'].forEach((type) => zone.addEventListener(type, () => zone.classList.remove('border-brand-500')));
    zone.addEventListener('drop', (e) => {
        e.preventDefault();
        if (!e.dataTransfer?.files.length) return;
        const transfer = new DataTransfer();
        transfer.items.add(e.dataTransfer.files[0]);
        input.files = transfer.files;
        check();
    });
});
// Kategori kegiatan (tab Ruangan): kotak surat izin hanya tampil & wajib untuk "acara_lain".
// Saat disembunyikan, input file di-disable dan dikosongkan agar tidak ikut terkirim.
const kategoriSelect = document.querySelector('[data-kategori-kegiatan]');
const suratWrapper = document.querySelector('[data-surat-wrapper]');
if (kategoriSelect && suratWrapper) {
    const suratInput = suratWrapper.querySelector('input[type="file"]');
    const syncSurat = () => {
        const wajib = kategoriSelect.value === 'acara_lain';
        suratWrapper.classList.toggle('hidden', !wajib);
        suratInput.disabled = !wajib;
        suratInput.required = wajib;
        if (!wajib && suratInput.value) {
            suratInput.value = '';
            suratInput.dispatchEvent(new Event('change'));
        }
    };
    kategoriSelect.addEventListener('change', syncSurat);
    syncSurat();
}
// Grafik dashboard: Chart.js hanya diunduh jika halaman punya <canvas data-chart>.
const kanvasGrafik = document.querySelectorAll('canvas[data-chart]');
if (kanvasGrafik.length) {
    import('./grafik.js').then(({ renderGrafik }) => kanvasGrafik.forEach(renderGrafik));
}
// Form pengembalian parsial: tampilkan total baik + rusak + hilang dibanding jumlah dipinjam.
document.querySelectorAll('form[data-pengembalian]').forEach((form) => {
    const target = Number(form.dataset.total);
    const info = form.querySelector('[data-total-info]');
    const inputs = form.querySelectorAll('[data-jumlah]');
    const sync = () => {
        const total = [...inputs].reduce((sum, el) => sum + (Number(el.value) || 0), 0);
        const pas = total === target;
        info.textContent = pas ? `Total ${total} dari ${target} unit ✓` : `Total ${total} dari ${target} unit — harus sama dengan ${target}.`;
        info.className = `mt-2 text-xs font-medium ${pas ? 'text-emerald-700' : 'text-red-600'}`;
    };
    inputs.forEach((el) => el.addEventListener('input', sync));
    sync();
});