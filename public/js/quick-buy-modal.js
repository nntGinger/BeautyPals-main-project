(() => {
    const dataEl = document.getElementById('bp-quickbuy-catalog');
    const modal = document.getElementById('bp-quick-buy-modal');
    if (!dataEl || !modal) return;

    let catalog = {};
    try {
        catalog = JSON.parse(dataEl.textContent || '{}');
    } catch {
        return;
    }

    const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const closeBtn = document.getElementById('bp-qb-close');
    const imgEl = document.getElementById('bp-qb-img');
    const imgFallback = document.getElementById('bp-qb-img-fallback');
    const brandEl = document.getElementById('bp-qb-brand');
    const titleEl = document.getElementById('bp-qb-title');
    const priceEl = document.getElementById('bp-qb-price');
    const stockEl = document.getElementById('bp-qb-stock');
    const selectedLabelEl = document.getElementById('bp-qb-selected-label');
    const variantsWrap = document.getElementById('bp-qb-variants');
    const skuCodeEl = document.getElementById('bp-qb-sku-code');
    const expiryEl = document.getElementById('bp-qb-expiry');
    const storeEl = document.getElementById('bp-qb-store');
    const qtyInput = document.getElementById('bp-qb-qty-input');
    const qtyDec = document.getElementById('bp-qb-qty-dec');
    const qtyInc = document.getElementById('bp-qb-qty-inc');
    const errorEl = document.getElementById('bp-qb-error');
    const form = document.getElementById('bp-qb-form');
    const skuInput = document.getElementById('bp-qb-sku-input');
    const qtyHidden = document.getElementById('bp-qb-qty-hidden');
    const buyNowInput = document.getElementById('bp-qb-buy-now');
    const addBtn = document.getElementById('bp-qb-add-btn');
    const buyBtn = document.getElementById('bp-qb-buy-btn');
    const pdpLink = document.getElementById('bp-qb-pdp-link');

    let currentSku = null;
    let lastTrigger = null;

    const fmtMoney = (n) => `${Number(n || 0).toLocaleString('vi-VN')} ₫`;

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

    function setError(message) {
        if (!errorEl) return;
        if (!message) {
            errorEl.hidden = true;
            errorEl.textContent = '';
            return;
        }
        errorEl.textContent = message;
        errorEl.hidden = false;
    }

    function syncQty() {
        if (!qtyInput) return;
        const max = Math.max(1, Number(currentSku?.available || 1));
        let val = parseInt(qtyInput.value || '1', 10);
        if (!Number.isFinite(val) || val < 1) val = 1;
        if (val > max) val = max;
        qtyInput.value = String(val);
        qtyInput.max = String(max);
        if (qtyHidden) qtyHidden.value = String(val);
    }

    function selectSku(sku) {
        currentSku = sku;
        setError('');

        const avail = Number(sku?.available || 0);
        if (priceEl) priceEl.textContent = fmtMoney(sku?.price || 0);
        if (selectedLabelEl) {
            selectedLabelEl.textContent = sku
                ? (sku.size && !String(sku.label).includes(sku.size) ? `${sku.label} (${sku.size})` : sku.label)
                : '—';
        }
        if (skuCodeEl) skuCodeEl.textContent = sku?.code || '—';
        if (expiryEl) expiryEl.textContent = sku?.expiry || '—';
        if (stockEl) {
            stockEl.textContent = avail > 0 ? `Còn ${avail} sản phẩm` : 'Tạm hết hàng';
            stockEl.classList.toggle('is-out', avail <= 0);
        }

        if (skuInput) skuInput.value = sku ? String(sku.id) : '';
        if (qtyInput) {
            qtyInput.value = '1';
            qtyInput.max = String(Math.max(1, avail));
            qtyInput.disabled = avail <= 0;
        }
        if (qtyHidden) qtyHidden.value = '1';

        if (addBtn) addBtn.disabled = avail <= 0;
        if (buyBtn) buyBtn.disabled = avail <= 0;

        variantsWrap?.querySelectorAll('.bp-qb-pill').forEach((pill) => {
            const active = sku && Number(pill.dataset.skuId) === Number(sku.id);
            pill.classList.toggle('is-active', active);
            pill.setAttribute('aria-checked', active ? 'true' : 'false');
        });
    }

    function openModal(productId, triggerEl) {
        const product = catalog[String(productId)];
        if (!product) return;

        lastTrigger = triggerEl || null;
        setError('');

        if (brandEl) brandEl.textContent = product.brand || 'BeautyPals';
        if (titleEl) titleEl.textContent = product.name || 'Chọn phân loại sản phẩm';
        if (storeEl) storeEl.textContent = product.vendor || 'BeautyPals';
        if (pdpLink && product.url) pdpLink.href = product.url;

        if (imgEl && imgFallback) {
            if (product.image) {
                imgEl.src = product.image;
                imgEl.alt = product.name || '';
                imgEl.hidden = false;
                imgFallback.hidden = true;
            } else {
                imgEl.hidden = true;
                imgFallback.hidden = false;
            }
        }

        const skus = Array.isArray(product.skus) ? product.skus : [];
        if (variantsWrap) {
            variantsWrap.innerHTML = '';
            skus.forEach((sku) => {
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = `bp-qb-pill${Number(sku.available) <= 0 ? ' is-oos' : ''}`;
                btn.dataset.skuId = String(sku.id);
                btn.setAttribute('role', 'radio');
                btn.setAttribute('aria-checked', 'false');
                btn.textContent = sku.size && !String(sku.label).includes(sku.size)
                    ? `${sku.label} (${sku.size})`
                    : sku.label;
                btn.addEventListener('click', () => selectSku(sku));
                variantsWrap.appendChild(btn);
            });
        }

        const defaultSku = skus.find((s) => Number(s.available) > 0) || skus[0] || null;
        selectSku(defaultSku);
        resetActionButtons();

        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        const firstInteractive = variantsWrap?.querySelector('.bp-qb-pill.is-active') || closeBtn;
        if (firstInteractive) firstInteractive.focus();
    }

    function resetActionButtons() {
        const oos = !currentSku || Number(currentSku.available || 0) <= 0;
        if (addBtn) {
            addBtn.disabled = oos;
            addBtn.textContent = 'Thêm vào giỏ hàng';
        }
        if (buyBtn) {
            buyBtn.disabled = oos;
            buyBtn.textContent = 'Mua ngay';
        }
        if (buyNowInput) {
            buyNowInput.value = '0';
        }
    }

    function closeModal() {
        if (modal.hidden) return;
        modal.hidden = true;
        document.body.style.overflow = '';
        resetActionButtons();
        if (lastTrigger && typeof lastTrigger.focus === 'function') {
            lastTrigger.focus();
        }
    }

    window.addEventListener('pageshow', () => {
        resetActionButtons();
        closeModal();
    });

    document.addEventListener('click', (event) => {
        const trigger = event.target.closest('[data-open-quick-buy]');
        if (!trigger) return;
        event.preventDefault();
        openModal(trigger.getAttribute('data-open-quick-buy'), trigger);
    });

    closeBtn?.addEventListener('click', closeModal);
    modal.addEventListener('click', (event) => {
        if (event.target === modal) closeModal();
    });
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) closeModal();
    });

    qtyDec?.addEventListener('click', () => {
        if (!qtyInput) return;
        qtyInput.value = String(Math.max(1, (parseInt(qtyInput.value || '1', 10) || 1) - 1));
        syncQty();
    });

    qtyInc?.addEventListener('click', () => {
        if (!qtyInput) return;
        const max = Math.max(1, Number(currentSku?.available || 1));
        qtyInput.value = String(Math.min(max, (parseInt(qtyInput.value || '1', 10) || 1) + 1));
        syncQty();
    });

    qtyInput?.addEventListener('change', syncQty);

    addBtn?.addEventListener('click', async () => {
        if (!form || !currentSku || Number(currentSku.available) <= 0) return;
        syncQty();
        setError('');

        const prevText = addBtn.textContent;
        addBtn.disabled = true;
        addBtn.textContent = 'Đang thêm...';

        try {
            const fd = new FormData();
            fd.append('_token', csrf);
            fd.append('sku_id', String(currentSku.id));
            fd.append('qty', String(qtyHidden?.value || '1'));

            const res = await fetch(form.action, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': csrf,
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: fd,
            });

            const data = await res.json().catch(() => null);
            if (!res.ok || !data || !data.ok) {
                setError(data?.errors?.sku_id?.[0] || data?.errors?.qty?.[0] || data?.message || 'Không thể thêm vào giỏ hàng.');
                return;
            }

            const badge = document.querySelector('[data-cart-badge]');
            if (badge && typeof data.cart_count === 'number') {
                badge.textContent = data.cart_count > 99 ? '99+' : String(data.cart_count);
                badge.setAttribute('aria-label', `${data.cart_count} sản phẩm trong giỏ`);
                badge.hidden = data.cart_count <= 0;
            }

            closeModal();
            showToast(data.message || 'Đã thêm sản phẩm vào giỏ hàng.');
        } catch {
            setError('Không thể kết nối máy chủ. Vui lòng thử lại.');
        } finally {
            addBtn.disabled = Number(currentSku?.available || 0) <= 0;
            addBtn.textContent = prevText;
        }
    });

    form?.addEventListener('submit', (event) => {
        if (!currentSku || Number(currentSku.available) <= 0) {
            event.preventDefault();
            setError('Phân loại này hiện tạm hết hàng.');
            return;
        }
        syncQty();
        if (buyNowInput) buyNowInput.value = '1';
        if (buyBtn) {
            buyBtn.disabled = true;
            buyBtn.textContent = 'Đang chuyển thanh toán...';
        }
    });
})();

