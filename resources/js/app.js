/**
 * Perlindungan ringan terhadap klik ganda pada form mutasi (POST/PUT/PATCH/DELETE).
 * Tidak memuat library besar yang tidak terpakai agar ukuran bundle tetap minimal.
 */
(() => {
    const lockForm = (form) => {
        if (form.dataset.submitting === 'true') {
            return false;
        }
        form.dataset.submitting = 'true';
        const buttons = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
        buttons.forEach((button) => {
            if (button.disabled) {
                return;
            }
            button.dataset.wasLockedBySubmit = 'true';
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
        });
        return true;
    };

    const unlockAll = () => {
        document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
            delete form.dataset.submitting;
            form.querySelectorAll('[data-was-locked-by-submit="true"]').forEach((button) => {
                button.disabled = false;
                button.removeAttribute('aria-busy');
                delete button.dataset.wasLockedBySubmit;
            });
        });
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        const method = (form.getAttribute('method') || 'GET').toUpperCase();
        if (method === 'GET' || form.hasAttribute('data-no-disable')) {
            return;
        }
        if (event.defaultPrevented) {
            return;
        }
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }
        if (!lockForm(form)) {
            event.preventDefault();
        }
    });

    // Pulihkan tombol jika pengguna kembali lewat tombol Back (bfcache).
    window.addEventListener('pageshow', unlockAll);
})();
