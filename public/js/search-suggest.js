(() => {
    const input = document.getElementById('bp-global-search');
    if (!input) return;

    const form = input.closest('form');
    if (!form) return;

    form.style.position = 'relative';

    const box = document.createElement('div');
    box.className = 'bp-suggest-box';
    box.id = 'bp-search-suggest';
    box.setAttribute('role', 'listbox');
    box.hidden = true;
    form.appendChild(box);

    let timer = null;
    let activeIdx = -1;
    let items = [];

    function escapeHtml(str) {
        return String(str || '').replace(/[&<>"']/g, (c) => ({
            '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
        }[c]));
    }

    function closeBox() {
        box.hidden = true;
        activeIdx = -1;
    }

    function render(data) {
        const sections = [];
        if (data.products && data.products.length) {
            sections.push(
                '<div class="bp-suggest-group"><div class="bp-suggest-label">Sản phẩm</div>'
                + data.products.map((p) =>
                    `<a class="bp-suggest-item" role="option" href="${escapeHtml(p.url)}">`
                    + `<span><strong>${escapeHtml(p.name)}</strong>${p.brand ? `<small> · ${escapeHtml(p.brand)}</small>` : ''}</span>`
                    + `<span class="bp-suggest-price">${Number(p.price || 0).toLocaleString('vi-VN')} ₫</span>`
                    + '</a>'
                ).join('')
                + '</div>'
            );
        }
        if (data.brands && data.brands.length) {
            sections.push(
                '<div class="bp-suggest-group"><div class="bp-suggest-label">Thương hiệu</div>'
                + data.brands.map((b) =>
                    `<a class="bp-suggest-item" role="option" href="${escapeHtml(b.url)}"><span>${escapeHtml(b.name)}</span><small>Thương hiệu →</small></a>`
                ).join('')
                + '</div>'
            );
        }
        if (data.ingredients && data.ingredients.length) {
            sections.push(
                '<div class="bp-suggest-group"><div class="bp-suggest-label">Thành phần INCI</div>'
                + data.ingredients.map((i) =>
                    `<a class="bp-suggest-item" role="option" href="${escapeHtml(i.url)}"><span><strong>${escapeHtml(i.name)}</strong> <small>(${escapeHtml(i.inci)})</small></span><small>Tra cứu →</small></a>`
                ).join('')
                + '</div>'
            );
        }

        if (!sections.length) {
            closeBox();
            return;
        }

        box.innerHTML = sections.join('');
        items = Array.from(box.querySelectorAll('.bp-suggest-item'));
        activeIdx = -1;
        box.hidden = false;
    }

    input.addEventListener('input', () => {
        window.clearTimeout(timer);
        const q = input.value.trim();
        if (q.length < 2) {
            closeBox();
            return;
        }
        timer = window.setTimeout(async () => {
            try {
                const url = `/search/suggest?q=${encodeURIComponent(q)}`;
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                render(data);
            } catch {
                closeBox();
            }
        }, 250);
    });

    input.addEventListener('keydown', (e) => {
        if (box.hidden || !items.length) return;
        if (e.key === 'ArrowDown') {
            e.preventDefault();
            activeIdx = (activeIdx + 1) % items.length;
            items.forEach((el, i) => el.classList.toggle('is-active', i === activeIdx));
        } else if (e.key === 'ArrowUp') {
            e.preventDefault();
            activeIdx = (activeIdx - 1 + items.length) % items.length;
            items.forEach((el, i) => el.classList.toggle('is-active', i === activeIdx));
        } else if (e.key === 'Enter' && activeIdx >= 0 && items[activeIdx]) {
            e.preventDefault();
            window.location.href = items[activeIdx].href;
        } else if (e.key === 'Escape') {
            closeBox();
        }
    });

    document.addEventListener('click', (e) => {
        if (!form.contains(e.target)) closeBox();
    });
})();

