(() => {
    document.addEventListener('submit', (event) => {
        const form = event.target.closest('form[data-once]');
        if (!form) return;

        if (form.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }

        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }

        form.dataset.submitting = 'true';
        const submitters = form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]');
        submitters.forEach((btn) => {
            btn.dataset.originalText = btn.textContent || btn.value || '';
            btn.disabled = true;
            if (btn.tagName === 'BUTTON') {
                btn.textContent = btn.getAttribute('data-loading-text') || 'Đang xử lý...';
            }
        });
    });

    window.addEventListener('pageshow', () => {
        document.querySelectorAll('form[data-once]').forEach((form) => {
            form.dataset.submitting = 'false';
            form.querySelectorAll('button[type="submit"], button:not([type]), input[type="submit"]').forEach((btn) => {
                btn.disabled = false;
                if (btn.tagName === 'BUTTON' && btn.dataset.originalText) {
                    btn.textContent = btn.dataset.originalText;
                }
            });
        });
    });
})();

