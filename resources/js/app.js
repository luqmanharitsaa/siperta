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
