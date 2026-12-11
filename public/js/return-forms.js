document.querySelectorAll('[data-return-form]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        const error = form.querySelector('[data-return-error]');
        const button = form.querySelector('button');
        const selected = (inputs, key) => Array.from(inputs)
            .filter((input) => Number(input.value) > 0)
            .map((input) => ({ [key]: Number(input.dataset.orderItem ?? input.dataset.batch), qty: Number(input.value) }));
        const payload = form.dataset.returnForm === 'customer'
            ? { reason: form.elements.reason.value, items: selected(form.querySelectorAll('[data-order-item]'), 'order_item_id') }
            : {
                items: Array.from(form.querySelectorAll('[data-return-item]'), (item) => ({
                    return_item_id: Number(item.dataset.returnItem),
                    batches: selected(item.querySelectorAll('[data-batch]'), 'batch_id'),
                })),
            };

        error.textContent = '';
        button.disabled = true;
        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.elements._token.value,
                },
                body: JSON.stringify(payload),
            });
            if (response.ok && !response.redirected) {
                window.location.assign(response.headers.get('Location') || form.dataset.success || window.location.href);
                return;
            }
            const result = await response.json().catch(() => ({}));
            error.textContent = Object.values(result.errors ?? {}).flat().join(' ')
                || result.message || 'Không thể xử lý yêu cầu. Vui lòng tải lại trang và thử lại.';
        } catch {
            error.textContent = 'Kết nối bị gián đoạn. Vui lòng thử lại.';
        } finally {
            button.disabled = false;
            if (error.textContent) error.focus();
        }
    });
});
