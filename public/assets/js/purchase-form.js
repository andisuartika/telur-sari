/* Form barang masuk (pembelian dan saldo awal): satuan per produk, jumlah masuk stok, subtotal, total, tambah/hapus baris. */
(() => {
    const rp = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const int = (el) => Math.max(0, parseInt(String(el?.value ?? '').replace(/\D/g, ''), 10) || 0);

    function calc(line) {
        const opt = line.querySelector('[data-line-product]').selectedOptions[0];
        const d = opt?.dataset || {};
        const perPack = parseInt(d.perPack, 10) || 0;
        const packUnit = d.packUnit || 'kemasan';
        const unit = d.unit || 'satuan';

        line.querySelectorAll('[data-line-pack-unit]').forEach((el) => (el.textContent = packUnit));
        line.querySelector('[data-line-unit]').textContent = unit;

        const last = line.querySelector('[data-line-lastprice]');
        last.textContent = d.lastPrice ? `Pembelian terakhir ${rp(parseInt(d.lastPrice, 10))}/${packUnit}` : '';

        const packs = int(line.querySelector('[data-line-packs]'));
        const loose = int(line.querySelector('[data-line-loose]'));
        const price = int(line.querySelector('[data-line-price]'));
        const qty = packs * perPack + loose;
        const subtotal = perPack > 0 ? Math.round((qty * price) / perPack) : 0;

        line.querySelector('[data-line-qty]').textContent = perPack > 0 && qty > 0 ? `${qty.toLocaleString('id-ID')} ${unit}` + (perPack > 1 && packs > 0 ? ` (${packs} ${packUnit}${loose ? ` + ${loose} ${unit}` : ''})` : '') : '-';
        line.querySelector('[data-line-subtotal]').textContent = rp(subtotal);
        return subtotal;
    }

    function recalc(root) {
        const total = [...root.querySelectorAll('[data-line]')].reduce((sum, line) => sum + calc(line), 0);
        root.querySelectorAll('[data-lines-total]').forEach((el) => (el.textContent = rp(total)));
    }

    function init(root) {
        root.dataset.linesReady = '1';
        const holder = root.querySelector('[data-lines]');
        const tpl = root.querySelector('template[data-line-template]');
        let counter = root.querySelectorAll('[data-line]').length;

        root.addEventListener('input', () => recalc(root));
        root.addEventListener('change', () => recalc(root));

        root.addEventListener('click', (e) => {
            if (e.target.closest('[data-add-line]') && tpl) {
                const html = tpl.innerHTML.replaceAll('__i__', counter++);
                holder.insertAdjacentHTML('beforeend', html);
                const line = holder.lastElementChild;
                window.initComboboxes?.(line);
                recalc(root);
                line.querySelector('[data-cb-trigger]')?.focus();
            }

            const remove = e.target.closest('[data-remove-line]');
            if (remove) {
                remove.closest('[data-line]').remove();
                recalc(root);
            }
        });

        recalc(root);
    }

    // Cara bayar: jatuh tempo hanya untuk kredit, terisi otomatis dari tempo supplier.
    function initPayment(form) {
        form.dataset.payReady = '1';
        const method = form.querySelector('[data-payment-method]');
        const field = form.querySelector('[data-due-field]');
        const due = form.querySelector('[data-due-at]');
        const date = form.querySelector('#purchased_at');
        const supplier = form.querySelector('#supplier_id');
        let manual = !!due.value;

        const suggest = () => {
            const term = parseInt(supplier?.selectedOptions[0]?.dataset.termDays, 10);
            const days = Number.isFinite(term) && term > 0 ? term : parseInt(form.dataset.defaultDays, 10) || 7;
            const base = date.value ? new Date(date.value + 'T00:00:00Z') : new Date();
            base.setUTCDate(base.getUTCDate() + days);
            return base.toISOString().slice(0, 10);
        };
        const sync = () => {
            const credit = method.value === 'credit';
            field.classList.toggle('hidden', !credit);
            if (credit && !manual) due.value = suggest();
        };

        due.addEventListener('input', () => (manual = true));
        [method, date, supplier].forEach((el) => el?.addEventListener('change', sync));
        sync();
    }

    document.addEventListener('click', (e) => {
        const fill = e.target.closest('[data-fill]');
        if (!fill) return;
        const target = document.querySelector(fill.dataset.fillTarget);
        target.value = window.formatThousands ? window.formatThousands(fill.dataset.fill) : fill.dataset.fill;
    });

    window.initPurchaseLines = (scope = document) => {
        scope.querySelectorAll('[data-lines-root]:not([data-lines-ready])').forEach(init);
        scope.querySelectorAll('[data-purchase-form]:not([data-pay-ready])').forEach(initPayment);
    };

    window.initPurchaseLines();
})();
