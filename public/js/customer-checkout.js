const checkout = document.getElementById('bp-checkout-form');

if (checkout) {
    const submit = checkout.querySelector('#bp-checkout-submit');
    const apply = checkout.querySelector('[data-voucher-apply]');
    const voucher = checkout.elements.voucher_code;
    const message = checkout.querySelector('#bp-voucher-message');
    const formatMoney = amount => new Intl.NumberFormat('vi-VN').format(amount) + ' ₫';
    let appliedCode = '';
    let quoting = false;

    function displayTotals(discount, total) {
        checkout.querySelector('[data-voucher-discount]').textContent = formatMoney(discount);
        checkout.querySelector('[data-checkout-total]').textContent = formatMoney(total);
    }

    function updateLabel() {
        submit.textContent = checkout.querySelector('[name=payment_method]:checked').dataset.submitLabel;
    }

    checkout.addEventListener('change', ({target}) => {
        if (target.name === 'payment_method') updateLabel();
    });

    voucher.addEventListener('input', () => {
        appliedCode = '';
        message.textContent = '';
        displayTotals(0, Number(checkout.dataset.subtotal));
    });

    apply.addEventListener('click', async () => {
        const code = voucher.value.trim().toUpperCase();
        if (!code || quoting) {
            if (!code) message.textContent = 'Vui lòng nhập mã giảm giá.';
            return;
        }

        quoting = true;
        apply.disabled = true;
        submit.disabled = true;
        appliedCode = '';
        displayTotals(0, Number(checkout.dataset.subtotal));
        message.textContent = 'Đang kiểm tra mã giảm giá…';
        const data = new FormData(checkout);
        data.set('voucher_code', code);

        try {
            const response = await fetch(checkout.dataset.voucherUrl, {
                method: 'POST',
                headers: {Accept: 'application/json'},
                body: data,
            });
            const result = await response.json();
            if (code !== voucher.value.trim().toUpperCase()) return;
            if (response.ok) {
                appliedCode = result.code;
                voucher.value = result.code;
                displayTotals(result.discount, result.total);
                message.textContent = 'Đã áp dụng mã ' + result.code + '.';
            } else {
                message.textContent = Object.values(result.errors ?? {}).flat()[0]
                    ?? 'Không thể áp dụng mã giảm giá.';
            }
        } catch {
            if (code === voucher.value.trim().toUpperCase()) {
                message.textContent = 'Không thể kiểm tra mã. Vui lòng thử lại.';
            }
        } finally {
            quoting = false;
            apply.disabled = false;
            submit.disabled = false;
        }
    });

    voucher.addEventListener('keydown', event => {
        if (event.key !== 'Enter') return;
        event.preventDefault();
        apply.click();
    });

    checkout.addEventListener('submit', event => {
        if (quoting || checkout.dataset.submitting === 'true') {
            event.preventDefault();
            return;
        }
        if (voucher.value.trim() && voucher.value.trim().toUpperCase() !== appliedCode) {
            event.preventDefault();
            apply.click();
            return;
        }
        checkout.dataset.submitting = 'true';
        submit.disabled = true;
        submit.textContent = 'Đang xử lý đơn hàng...';
    });

    window.addEventListener('pageshow', () => {
        checkout.dataset.submitting = 'false';
        submit.disabled = quoting;
        updateLabel();
    });
}
