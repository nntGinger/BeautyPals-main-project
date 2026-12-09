(() => {
    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    function showToast(message) {
        if (!message) return;
        let toast = document.getElementById('bp-toast');
        if (!toast) {
            toast = document.createElement('div');
            toast.id = 'bp-toast';
            toast.className = 'bp-toast';
            toast.setAttribute('role', 'status');
            toast.setAttribute('aria-live', 'polite');
            document.body.appendChild(toast);
        }
        toast.textContent = message;
        toast.classList.add('is-visible');
        window.clearTimeout(toast._hideTimer);
        toast._hideTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 2600);
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-wishlist-form]');
        if (!form) return;

        event.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        if (btn) btn.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: new FormData(form),
            });

            if (!response.ok) {
                form.submit();
                return;
            }

            const data = await response.json();
            if (btn) {
                btn.classList.toggle('is-active', Boolean(data.wishlisted));
                btn.setAttribute('aria-pressed', data.wishlisted ? 'true' : 'false');
                if (btn.hasAttribute('data-wishlist-text')) {
                    btn.textContent = data.wishlisted ? '♥ Đã yêu thích' : '♡ Yêu thích';
                } else {
                    btn.textContent = data.wishlisted ? '♥' : '♡';
                    btn.setAttribute('aria-label', data.wishlisted ? 'Bỏ khỏi yêu thích' : 'Thêm vào yêu thích');
                }
            }

            const badge = document.querySelector('[data-wishlist-badge]');
            if (badge && typeof data.count === 'number') {
                badge.textContent = data.count > 99 ? '99+' : String(data.count);
                badge.hidden = data.count <= 0;
            }

            showToast(data.message);
        } catch {
            form.submit();
        } finally {
            if (btn) btn.disabled = false;
        }
    });
})();

