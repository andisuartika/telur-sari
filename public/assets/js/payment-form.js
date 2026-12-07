/* Form terima pembayaran: tagihan terbuka pelanggan, isi nominal otomatis, peringatan lebih bayar. */
(() => {
    const rp = (n) => 'Rp' + Math.round(n).toLocaleString('id-ID');
    const int = (el) => Math.max(0, parseInt(String(el?.value ?? '').replace(/\D/g, ''), 10) || 0);
    const esc = (s) => String(s).replace(/[&<>"]/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' }[c]));

    function init(form) {
        form.dataset.payReady = '1';
        const customer = form.querySelector('[data-pay-customer]');
        const list = form.querySelector('[data-pay-invoices]');
        const amount = form.querySelector('#amount');
        const warn = form.querySelector('[data-pay-warn]');
        const url = form.dataset.invoicesUrl;
        const specific = !!form.querySelector('[name="sale_id"]');
        let total = parseInt(form.dataset.total, 10) || 0;

        const setAmount = (n) => (amount.value = window.formatThousands ? window.formatThousands(n) : n);

        function check() {
            warn.textContent = int(amount) > total && total > 0 ? `Nominal melebihi total tagihan (${rp(total)}).` : '';
        }

        async function load() {
            if (!customer?.value || specific) return;
            list.innerHTML = '<p class="text-sm text-slate-400 m-0">Memuat tagihan...</p>';
            try {
                const res = await fetch(url.replace('__id__', customer.value), { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await res.json();
                total = data.total;
                list.innerHTML = data.sales.length
                    ? '<ul class="divide-y divide-gray-100 m-0 p-0 list-none text-sm">' + data.sales.map((s) =>
                        `<li class="flex items-center justify-between py-1.5"><span>${esc(s.number)} <span class="text-slate-400">· ${esc(s.sold_at)}</span>${s.overdue ? ' <span class="text-rose-600 font-semibold">lewat tempo</span>' : ''}</span><strong>${rp(s.remaining)}</strong></li>`).join('') + '</ul>'
                    : '<p class="text-sm text-slate-400 m-0">Pelanggan ini tidak punya tagihan terbuka.</p>';
                form.querySelector('[data-pay-total]').textContent = rp(total);
                setAmount(total);
                check();
            } catch {
                list.innerHTML = '<p class="text-sm text-rose-600 m-0">Gagal memuat tagihan.</p>';
            }
        }

        customer?.addEventListener('change', load);
        form.addEventListener('input', check);
        form.addEventListener('click', (e) => {
            if (e.target.closest('[data-pay-fill]')) { setAmount(total); check(); }
        });
        check();
    }

    window.initPaymentForm = (scope = document) => {
        scope.querySelectorAll('[data-pay-form]:not([data-pay-ready])').forEach(init);
    };
    window.initPaymentForm();
})();
