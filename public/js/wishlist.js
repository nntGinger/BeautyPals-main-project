const wishlistForms = [...document.querySelectorAll('[data-wishlist-form]')];
const wishlistBadge = document.querySelector('[data-wishlist-count]');

for (const form of wishlistForms) {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const button = form.querySelector('button');
        const method = form.elements._method;
        const error = form.querySelector('[data-wishlist-error]');
        const fields = new FormData(form);
        error.hidden = true;

        for (const wishlistForm of wishlistForms) {
            wishlistForm.querySelector('button').disabled = true;
        }

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { Accept: 'application/json' },
                body: fields,
            });

            if (response.status === 401 || response.status === 419) {
                error.textContent = 'Phiên làm việc đã hết hạn. Hãy tải lại trang để tiếp tục.';
                error.hidden = false;
                return;
            }

            if (!response.ok) {
                throw new Error('Wishlist request failed');
            }

            const { saved, count } = await response.json();
            button.setAttribute('aria-pressed', String(saved));
            button.querySelector('span').textContent = saved ? '♥' : '♡';
            method.value = saved ? 'DELETE' : 'PUT';
            wishlistBadge.textContent = count > 99 ? '99+' : String(count);
            wishlistBadge.setAttribute('aria-label', `${count} sản phẩm yêu thích`);
            wishlistBadge.hidden = count === 0;

            const row = form.closest('[data-wishlist-row]');
            if (row && !saved) {
                const list = row.closest('[data-wishlist-list]');
                row.remove();
                if (!list.querySelector('[data-wishlist-row]')) {
                    if (count > 0) {
                        window.location.assign(list.dataset.emptyUrl);
                    } else {
                        list.querySelector('[data-wishlist-empty]').hidden = false;
                    }
                }
            }
        } catch {
            error.textContent = 'Chưa thể cập nhật danh sách yêu thích. Vui lòng thử lại.';
            error.hidden = false;
        } finally {
            for (const wishlistForm of wishlistForms) {
                wishlistForm.querySelector('button').disabled = false;
            }
        }
    });
}
