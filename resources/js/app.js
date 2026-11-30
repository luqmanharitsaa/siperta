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
