/* Form penyesuaian stok dan form krat: pratinjau stok/saldo sebelum dan sesudah disimpan. */
(() => {
    const rp = (n) => 'Rp' + Math.abs(Math.round(n)).toLocaleString('id-ID');
    const int = (el) => Math.max(0, parseInt(String(el?.value ?? '').replace(/\D/g, ''), 10) || 0);
    const fmt = (n) => n.toLocaleString('id-ID');

    function stockText(qty, perPack, packUnit, unit) {
        if (perPack <= 1) return `${fmt(qty)} ${unit}`;
        const packs = Math.floor(qty / perPack);
        const loose = qty % perPack;
        if (qty === 0) return `0 ${packUnit}`;
        if (loose === 0) return `${fmt(packs)} ${packUnit}`;
        if (packs === 0) return `${fmt(loose)} ${unit}`;
        return `${fmt(packs)} ${packUnit} ${loose} ${unit}`;
    }

    function initAdjust(form) {
        form.dataset.adjustReady = '1';
        const batchEl = form.querySelector('[data-adjust-batch]');
        const dirBox = form.querySelector('[data-adjust-direction]');

        function recalc() {
            const opt = batchEl.selectedOptions[0];
            const reason = form.querySelector('[data-adjust-reason]:checked')?.value;
            const plus = reason === 'opname' && form.querySelector('[name="direction"]:checked')?.value === 'plus';
            dirBox.classList.toggle('hidden', reason !== 'opname');

            const before = form.querySelector('[data-adjust-before]');
            const after = form.querySelector('[data-adjust-after]');
            const value = form.querySelector('[data-adjust-value]');
            const warn = form.querySelector('[data-adjust-warn]');
            form.querySelector('[data-adjust-value-label]').textContent = plus ? 'Nilai tambahan stok' : 'Nilai kerugian';

            if (!opt || !opt.value) {
                before.textContent = after.textContent = value.textContent = '-';
                warn.textContent = '';
                return;
            }

            const d = opt.dataset;
            const perPack = parseInt(d.perPack, 10) || 1;
            const remaining = parseInt(d.remaining, 10) || 0;
            const cost = parseInt(d.cost, 10) || 0;
            const qtyIn = parseInt(d.qtyIn, 10) || 0;
            const totalCost = parseInt(d.totalCost, 10) || 0;

            // Satuan kemasan hanya bila produk punya kemasan berisi lebih dari 1.
            const packRadio = form.querySelector('[data-adjust-unit][value="pack"]');
            packRadio.closest('label').classList.toggle('hidden', perPack <= 1);
            if (perPack <= 1 && packRadio.checked) form.querySelector('[data-adjust-unit][value="base"]').checked = true;
            form.querySelector('[data-unit-label="pack"]').textContent = d.packUnit || 'kemasan';
            form.querySelector('[data-unit-label="base"]').textContent = d.unit || 'satuan';

            const unit = form.querySelector('[data-adjust-unit]:checked')?.value || 'base';
            const units = int(form.querySelector('[data-adjust-qty]')) * (unit === 'pack' ? perPack : 1);
            const next = plus ? remaining + units : remaining - units;
            const money = plus
                ? (qtyIn > 0 ? Math.round(totalCost * units / qtyIn) : 0)
                : (units >= remaining ? cost : (remaining > 0 ? Math.round(cost * units / remaining) : 0));

            before.textContent = stockText(remaining, perPack, d.packUnit, d.unit);
            after.textContent = units ? stockText(Math.max(0, next), perPack, d.packUnit, d.unit) : '-';
            after.className = 'font-bold m-0 ' + (!units ? '' : plus ? 'text-emerald-600' : 'text-rose-600');
            value.textContent = units ? (plus ? '+' : '−') + rp(money) : '-';
            value.className = 'font-bold m-0 ' + (!units ? '' : plus ? 'text-emerald-600' : 'text-rose-600');

            warn.textContent = !plus && units > remaining
                ? `Melebihi stok batch. Tersisa ${stockText(remaining, perPack, d.packUnit, d.unit)}.`
                : plus && next > qtyIn
                    ? `Stok batch tidak boleh melebihi jumlah masuknya (${stockText(qtyIn, perPack, d.packUnit, d.unit)}).`
                    : '';
        }

        form.addEventListener('input', recalc);
        form.addEventListener('change', recalc);
        recalc();
    }

    function initTray(form) {
        form.dataset.trayReady = '1';
        const customer = form.querySelector('[data-tray-customer]');

        function recalc() {
            const opt = customer.selectedOptions[0];
            const type = form.querySelector('[data-tray-type]:checked')?.value || 'paper';
            const out = int(form.querySelector('[data-tray-out]'));
            const back = int(form.querySelector('[data-tray-in]'));
            const beforeEl = form.querySelector('[data-tray-before]');
            const afterEl = form.querySelector('[data-tray-after]');
            const warn = form.querySelector('[data-tray-warn]');
            const chosen = opt && opt.value;

            form.querySelectorAll('[data-tray-balance]').forEach((el) => {
                const key = el.dataset.trayBalance === 'paper' ? 'trayPaper' : 'trayPlastic';
                el.textContent = chosen ? fmt(parseInt(opt.dataset[key], 10) || 0) : '-';
            });

            if (!chosen) {
                beforeEl.textContent = afterEl.textContent = '-';
                warn.textContent = '';
                return;
            }

            const before = parseInt(opt.dataset[type === 'paper' ? 'trayPaper' : 'trayPlastic'], 10) || 0;
            const after = before + out - back;
            beforeEl.textContent = fmt(before);
            afterEl.textContent = out || back ? fmt(after) : '-';
            afterEl.className = 'font-bold text-lg m-0 ' + (after < 0 ? 'text-rose-600' : '');
            warn.textContent = after < 0
                ? `Yang kembali (${fmt(back)}) lebih banyak dari yang ada di pelanggan (${fmt(before + out)}). Mungkin keluar dan kembali tertukar.`
                : '';
        }

        form.addEventListener('input', recalc);
        form.addEventListener('change', recalc);
        recalc();
    }

    window.initStockForms = (scope = document) => {
        scope.querySelectorAll('[data-adjust-form]:not([data-adjust-ready])').forEach(initAdjust);
        scope.querySelectorAll('[data-tray-form]:not([data-tray-ready])').forEach(initTray);
    };

    window.initStockForms();
})();
