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
        toast._hideTimer = window.setTimeout(() => toast.classList.remove('is-visible'), 2800);
    }

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-ajax-cart]');
        if (!form) return;

        if (event.submitter && event.submitter.name === 'buy_now' && event.submitter.value === '1') {
            return;
        }

        event.preventDefault();
        const btn = event.submitter || form.querySelector('button[type="submit"]');
        const prevText = btn ? btn.textContent : '';
        if (btn) {
            btn.disabled = true;
            btn.textContent = 'Đang thêm...';
        }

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

            const data = await response.json().catch(() => null);
            if (!response.ok || !data || !data.ok) {
                const errMsg = data?.message || data?.errors?.sku_id?.[0] || data?.errors?.qty?.[0] || 'Không thể thêm sản phẩm vào giỏ hàng.';
                showToast(errMsg);
                return;
            }

            const badge = document.querySelector('[data-cart-badge]');
            if (badge && typeof data.cart_count === 'number') {
                badge.textContent = data.cart_count > 99 ? '99+' : String(data.cart_count);
                badge.setAttribute('aria-label', `${data.cart_count} sản phẩm trong giỏ`);
                badge.hidden = data.cart_count <= 0;
            }

            showToast(data.message || 'Đã thêm sản phẩm vào giỏ hàng.');
        } catch {
            form.submit();
        } finally {
            if (btn) {
                btn.disabled = false;
                btn.textContent = prevText;
            }
        }
    });
})();

