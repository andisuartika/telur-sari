/* Form penjualan: satu baris = satu batch. Hitung subtotal, cek stok, peringatan di bawah modal,
   pembayaran/sisa tagihan, jatuh tempo bawaan, dan peringatan batas piutang. */
(() => {
    const rp = (n) => (n < 0 ? '-' : '') + 'Rp' + Math.abs(Math.round(n)).toLocaleString('id-ID');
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

    // Baca data batch dari opsi terpilih.
    function batchOf(line) {
        const opt = line.querySelector('[data-line-batch]').selectedOptions[0];
        if (!opt || !opt.value) return null;
        const d = opt.dataset;
        return {
            id: opt.value,
            perPack: parseInt(d.perPack, 10) || 1,
            packUnit: d.packUnit || 'kemasan',
            unit: d.unit || 'satuan',
            remaining: parseInt(d.remaining, 10) || 0,
            cost: parseInt(d.cost, 10) || 0,
            suggested: parseInt(d.suggested, 10) || 0,
        };
    }

    const unitOf = (line) => line.querySelector('[data-line-unit-radio]:checked')?.value || 'pack';

    function calcLine(line, used) {
        const b = batchOf(line);
        const warn = line.querySelector('[data-line-warn]');
        const info = line.querySelector('[data-line-info]');
        const priceUnitEl = line.querySelector('[data-line-price-unit]');
        const radios = line.querySelectorAll('[data-line-unit-radio]');

        if (!b) {
            info.textContent = 'Pilih barang untuk melihat stok dan modal.';
            warn.textContent = '';
            line.querySelector('[data-line-subtotal]').textContent = 'Rp0';
            return 0;
        }

        // Tanpa kemasan (isi 1): hanya satuan dasar.
        const packable = b.perPack > 1;
        radios.forEach((r) => {
            const wrap = r.closest('label');
            if (r.value === 'pack') wrap.classList.toggle('hidden', !packable);
        });
        let unit = unitOf(line);
        if (!packable && unit === 'pack') {
            line.querySelector('[data-line-unit-radio][value="base"]').checked = true;
            unit = 'base';
        }

        line.querySelector('[data-unit-label="pack"]').textContent = b.packUnit;
        line.querySelector('[data-unit-label="base"]').textContent = b.unit;
        priceUnitEl.textContent = unit === 'pack' ? b.packUnit : b.unit;

        const qty = int(line.querySelector('[data-line-qty-input]'));
        const priceEl = line.querySelector('[data-line-price]');
        const price = int(priceEl);
        const units = unit === 'pack' ? qty * b.perPack : qty;
        const subtotal = qty * price;
        const perUnitCost = b.remaining > 0 ? b.cost / b.remaining : 0;
        const cost = units >= b.remaining && units > 0 ? b.cost : Math.round(perUnitCost * units);

        used[b.id] = (used[b.id] || 0) + units;

        const modalPerSelling = unit === 'pack' ? Math.round(perUnitCost * b.perPack) : Math.round(perUnitCost);
        info.innerHTML = `Sisa stok <strong class="text-slate-700">${stockText(b.remaining, b.perPack, b.packUnit, b.unit)}</strong> · modal <strong class="text-slate-700">${rp(modalPerSelling)}</strong>/${unit === 'pack' ? b.packUnit : b.unit}`
            + (b.suggested && unit === 'pack' ? ` · saran jual <strong class="text-slate-700">${rp(b.suggested)}</strong>` : '');

        const msgs = [];
        if (used[b.id] > b.remaining) {
            msgs.push(`Stok tidak cukup. Tersisa ${stockText(b.remaining, b.perPack, b.packUnit, b.unit)}.`);
        }
        if (units > 0 && price > 0 && subtotal < cost) {
            msgs.push(`Harga di bawah modal: modal ${rp(cost)}, rugi ${rp(cost - subtotal)}.`);
        }
        warn.textContent = msgs.join(' ');
        warn.className = 'mt-3 rounded-lg px-3 py-2 text-sm empty:hidden ' + (used[b.id] > b.remaining ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-700');

        line.querySelector('[data-line-subtotal]').textContent = rp(subtotal);
        return subtotal;
    }

    const addDays = (iso, days) => {
        const d = iso ? new Date(iso + 'T00:00:00Z') : new Date();
        d.setUTCDate(d.getUTCDate() + days);
        return d.toISOString().slice(0, 10);
    };

    function init(form) {
        form.dataset.saleReady = '1';
        const holder = form.querySelector('[data-lines]');
        const tpl = form.querySelector('template[data-line-template]');
        const customer = form.querySelector('[data-sale-customer]');
        const paidEl = form.querySelector('[name="paid_amount"]');
        const due = form.querySelector('[data-due-at]');
        const dueField = form.querySelector('[data-due-field]');
        const soldAt = form.querySelector('#sold_at');
        let counter = form.querySelectorAll('[data-line]').length;
        let manualDue = !!due.value;
        let paidTouched = false;

        function recalc() {
            const used = {};
            const total = [...form.querySelectorAll('[data-line]')].reduce((sum, line) => sum + calcLine(line, used), 0);
            let paid = int(paidEl);
            if (paid > total) paid = total;
            const remaining = total - paid;

            form.querySelector('[data-sale-total]').textContent = rp(total);
            form.querySelector('[data-sale-remaining]').textContent = rp(remaining);
            form.querySelector('[data-sale-remaining]').className = 'text-2xl font-extrabold m-0 ' + (remaining > 0 ? 'text-rose-600' : 'text-emerald-600');
            dueField.classList.toggle('hidden', remaining <= 0);
            form.querySelector('[data-sale-status]').textContent = total === 0 ? '' : remaining === 0 ? 'Nota akan langsung lunas.' : paid > 0 ? 'Nota dibayar sebagian (DP), sisanya jadi tagihan.' : 'Belum ada pembayaran, seluruhnya jadi tagihan.';

            // Info dan peringatan batas piutang pelanggan.
            const opt = customer.selectedOptions[0];
            const info = form.querySelector('[data-credit-info]');
            const warn = form.querySelector('[data-credit-warn]');
            if (opt && opt.value) {
                const outstanding = parseInt(opt.dataset.outstanding, 10) || 0;
                const limit = parseInt(opt.dataset.limit, 10) || 0;
                info.textContent = `Piutang berjalan ${rp(outstanding)}` + (limit ? ` · batas ${rp(limit)}` : ' · tanpa batas');
                warn.textContent = limit && outstanding + remaining > limit
                    ? `Piutang pelanggan akan menjadi ${rp(outstanding + remaining)}, melewati batas ${rp(limit)}. Nota tetap bisa disimpan.`
                    : '';
            } else {
                info.textContent = '';
                warn.textContent = '';
            }
        }

        function suggestDue() {
            const term = parseInt(customer.selectedOptions[0]?.dataset.termDays, 10);
            const days = Number.isFinite(term) && term > 0 ? term : parseInt(form.dataset.defaultDays, 10) || 7;
            if (!manualDue) due.value = addDays(soldAt.value, days);
        }

        form.addEventListener('input', (e) => {
            if (e.target === paidEl) paidTouched = true;
            recalc();
        });
        form.addEventListener('change', (e) => {
            const line = e.target.closest?.('[data-line]');
            // Harga bawaan dari saran jual batch bila belum diisi.
            if (line && e.target.matches('[data-line-batch], [data-line-unit-radio]')) {
                const b = batchOf(line);
                const priceEl = line.querySelector('[data-line-price]');
                if (b && b.suggested && unitOf(line) === 'pack' && !int(priceEl)) {
                    priceEl.value = window.formatThousands ? window.formatThousands(b.suggested) : b.suggested;
                }
            }
            if (e.target === customer || e.target === soldAt) suggestDue();
            recalc();
        });
        due.addEventListener('input', () => (manualDue = true));

        form.addEventListener('click', (e) => {
            if (e.target.closest('[data-add-line]') && tpl) {
                holder.insertAdjacentHTML('beforeend', tpl.innerHTML.replaceAll('__i__', counter++));
                const line = holder.lastElementChild;
                window.initComboboxes?.(line);
                recalc();
                line.querySelector('[data-cb-trigger]')?.focus();
            }
            const remove = e.target.closest('[data-remove-line]');
            if (remove) {
                remove.closest('[data-line]').remove();
                recalc();
            }
            if (e.target.closest('[data-pay-all]')) {
                const total = [...form.querySelectorAll('[data-line]')].reduce((s, l) => s + int(l.querySelector('[data-line-qty-input]')) * int(l.querySelector('[data-line-price]')), 0);
                paidEl.value = window.formatThousands ? window.formatThousands(total) : total;
                recalc();
            }
            if (e.target.closest('[data-pay-none]')) {
                paidEl.value = '';
                recalc();
            }
        });

        suggestDue();
        recalc();
    }

    window.initSaleForm = (scope = document) => {
        scope.querySelectorAll('[data-sale-form]:not([data-sale-ready])').forEach(init);
    };

    window.initSaleForm();
})();
