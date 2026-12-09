const cart = document.querySelector('[data-cart-selection]');

if (cart) {
    const all = cart.querySelector('[data-select-all]');
    const shops = [...cart.querySelectorAll('[data-cart-shop]')];
    const selected = [...cart.querySelectorAll('[data-select-item]')];
    const storageKey = 'beautypals-cart-unselected-' + cart.dataset.cartSelection;
    const money = new Intl.NumberFormat('vi-VN');
    const formatMoney = value => money.format(value) + ' ₫';

    try {
        const unchecked = new Set(JSON.parse(sessionStorage.getItem(storageKey) || '[]'));
        selected.forEach(item => { item.checked = !unchecked.has(item.value); });
    } catch {
        // Cart selection still works when browser storage is unavailable.
    }

    function updateTotals() {
        let subtotal = 0;
        let quantity = 0;
        let shopCount = 0;
        for (const shop of shops) {
            const items = [...shop.querySelectorAll('[data-select-item]')];
            const checked = items.filter(item => item.checked);
            const toggle = shop.querySelector('[data-select-shop]');
            toggle.checked = checked.length === items.length;
            toggle.indeterminate = checked.length > 0 && !toggle.checked;

            let shopSubtotal = 0;
            for (const item of checked) {
                const row = item.closest('[data-line-total]');
                shopSubtotal += Number(row.dataset.lineTotal);
                quantity += Number(row.dataset.quantity);
            }
            shop.querySelector('[data-shop-total]').textContent = formatMoney(shopSubtotal);
            subtotal += shopSubtotal;
            shopCount += Number(checked.length > 0);
        }

        all.checked = selected.every(item => item.checked);
        all.indeterminate = !all.checked && selected.some(item => item.checked);
        cart.querySelector('[data-selected-total]').textContent = formatMoney(subtotal);
        cart.querySelector('[data-selected-quantity]').textContent = quantity;
        cart.querySelector('[data-selected-shops]').textContent = shopCount;
        cart.querySelector('[data-cart-checkout]').disabled = quantity === 0;
    }

    cart.addEventListener('change', ({target}) => {
        if (target === all) {
            selected.forEach(item => { item.checked = all.checked; });
        } else if (target.matches('[data-select-shop]')) {
            target.closest('[data-cart-shop]').querySelectorAll('[data-select-item]').forEach(item => {
                item.checked = target.checked;
            });
        } else if (!target.matches('[data-select-item]')) {
            return;
        }

        updateTotals();
        try {
            sessionStorage.setItem(storageKey, JSON.stringify(selected.filter(item => !item.checked).map(item => item.value)));
        } catch {
            // The current page retains selection without browser storage.
        }
    });

    cart.addEventListener('click', event => {
        const step = event.target.closest('[data-step]');
        if (!step) return;
        const form = step.form;
        const input = form.elements.qty;
        input.value = Math.max(1, (input.valueAsNumber || 1) + Number(step.dataset.step));
        form.requestSubmit();
    });

    updateTotals();
}
