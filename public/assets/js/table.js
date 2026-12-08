/* Telur Sari: tabel data (pilih baris, aksi massal, cari otomatis), modal form, dan konfirmasi hapus. */
(() => {
    const modal = document.getElementById('app-modal');
    if (!modal) return;

    const body = modal.querySelector('[data-modal-body]');
    const panel = modal.querySelector('[data-modal-panel]');
    const sizes = { md: 'max-w-xl', lg: 'max-w-2xl', xl: 'max-w-4xl' };
    const xhr = { 'X-Requested-With': 'XMLHttpRequest' };

    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function openModal(html, size = 'md') {
        body.innerHTML = html;
        panel.classList.remove(...Object.values(sizes));
        panel.classList.add(sizes[size] || sizes.md);
        modal.classList.remove('hidden');
        document.body.classList.add('overflow-hidden');
        window.initMapPickers?.(body);
        window.initComboboxes?.(body);
        window.initPurchaseLines?.(body);
        window.initSaleForm?.(body);
        window.initPaymentForm?.(body);
        window.initStockForms?.(body);
        body.querySelector('input:not([type=hidden]):not([type=checkbox]), select, textarea')?.focus();
    }

    function closeModal() {
        modal.classList.add('hidden');
        document.body.classList.remove('overflow-hidden');
        body.innerHTML = '';
        onConfirm = null;
    }

    /* ---------- Modal form (tambah / ubah) ---------- */
    document.addEventListener('click', async (e) => {
        const trigger = e.target.closest('[data-modal-url]');
        if (trigger) {
            e.preventDefault();
            const url = trigger.dataset.modalUrl;
            try {
                const res = await fetch(url, { headers: xhr });
                if (!res.ok) throw new Error(res.status);
                const html = await res.text();
                const tpl = document.createElement('template');
                tpl.innerHTML = html;
                openModal(html, tpl.content.firstElementChild?.dataset.modalSize);
            } catch {
                window.location.href = url; // cadangan: halaman penuh
            }
            return;
        }

        if (e.target.closest('[data-modal-close]') || e.target === modal.querySelector('[data-modal-backdrop]') || e.target === modal.querySelector('[data-modal-scroll]')) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && !modal.classList.contains('hidden')) closeModal();
    });

    /* Error per kolom tampil di bawah kolomnya; pesan umum muncul sebagai toast di pojok kanan. */
    function showErrors(form, errors, message) {
        form.querySelectorAll('[data-error-for]').forEach((el) => (el.textContent = ''));
        const top = form.querySelector('[data-form-error]');
        if (top) top.textContent = '';

        let general = message || '';
        let marked = 0;
        for (const [key, msgs] of Object.entries(errors || {})) {
            const target = form.querySelector(`[data-error-for="${key}"]`) || form.querySelector(`[data-error-for="${key.split('.')[0]}"]`);
            if (target) {
                target.textContent = msgs[0];
                marked++;
            } else if (!general) {
                general = msgs[0];
            }
        }

        if (!general && marked) general = 'Periksa lagi isian yang ditandai merah.';
        if (general) {
            if (window.toast) window.toast(marked && general.startsWith('Periksa') ? 'warning' : 'error', general);
            else if (top) top.textContent = general;
        }

        form.querySelector('[data-error-for]:not(:empty), [data-form-error]:not(:empty)')?.scrollIntoView({ block: 'center', behavior: 'smooth' });
    }

    async function submitAjax(form) {
        const btn = form.querySelector('[type=submit]');
        btn.disabled = true;
        showErrors(form, {}, '');

        try {
            const res = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: { ...xhr, Accept: 'application/json' },
            });
            const data = await res.json().catch(() => ({}));

            if (res.ok) {
                window.location.href = data.redirect || window.location.href;
                return;
            }
            showErrors(form, data.errors, res.status === 422 && data.errors ? '' : data.message || 'Terjadi kesalahan. Coba lagi.');
        } catch {
            showErrors(form, {}, 'Tidak bisa terhubung ke server. Coba lagi.');
        }

        btn.disabled = false;
    }

    /* ---------- Konfirmasi (hapus, aksi massal) ---------- */
    let onConfirm = null;

    function confirmBox(message, label, action) {
        onConfirm = action;
        openModal(`
            <div class="p-6">
                <div class="size-12 rounded-full bg-rose-50 text-rose-600 inline-flex items-center justify-center text-2xl"><i class="ri-error-warning-line"></i></div>
                <h4 class="text-xl font-bold mt-4 mb-1">Konfirmasi</h4>
                <p class="text-slate-500 m-0">${esc(message)}</p>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" data-modal-close class="rounded-lg px-5 py-2 font-semibold bg-gray-100 text-slate-600 hover:bg-gray-200">Batal</button>
                    <button type="button" data-confirm-ok class="rounded-lg px-5 py-2 font-semibold bg-rose-600 hover:bg-rose-700 text-white">${esc(label)}</button>
                </div>
            </div>`);
        body.querySelector('[data-confirm-ok]').focus();
    }

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-confirm-ok]') && onConfirm) {
            const run = onConfirm;
            closeModal();
            run();
        }
    });

    document.addEventListener('submit', (e) => {
        const form = e.target;

        if (form.matches('[data-ajax-form]')) {
            e.preventDefault();
            submitAjax(form);
            return;
        }

        const source = e.submitter?.dataset.confirm ? e.submitter : form;
        if (!source.dataset.confirm) return;

        if (form.dataset.confirmed) {
            delete form.dataset.confirmed;
            return;
        }

        e.preventDefault();
        const count = document.querySelectorAll('[data-select-row]:checked').length;
        const submitter = e.submitter;
        confirmBox(source.dataset.confirm.replace('{n}', count), source.dataset.confirmLabel || 'Hapus', () => {
            form.dataset.confirmed = '1';
            form.requestSubmit(submitter);
        });
    });

    /* ---------- Pilih baris + aksi massal ---------- */
    function syncSelection() {
        const rows = [...document.querySelectorAll('[data-select-row]:not(:disabled)')];
        const checked = rows.filter((r) => r.checked);
        const all = document.querySelector('[data-select-all]');
        const bar = document.querySelector('[data-bulk-bar]');

        if (all) {
            all.checked = rows.length > 0 && checked.length === rows.length;
            all.indeterminate = checked.length > 0 && checked.length < rows.length;
        }
        if (bar) {
            bar.classList.toggle('hidden', checked.length === 0);
            bar.querySelector('[data-bulk-count]').textContent = checked.length;
        }
        rows.forEach((r) => r.closest('tr')?.classList.toggle('bg-indigo-50/60', r.checked));
    }

    document.addEventListener('change', (e) => {
        if (e.target.matches('[data-select-all]')) {
            document.querySelectorAll('[data-select-row]:not(:disabled)').forEach((r) => (r.checked = e.target.checked));
            syncSelection();
        } else if (e.target.matches('[data-select-row]')) {
            syncSelection();
        } else if (e.target.matches('[data-autosubmit-change]')) {
            e.target.form.requestSubmit();
        }
    });

    document.addEventListener('click', (e) => {
        if (e.target.closest('[data-select-clear]')) {
            document.querySelectorAll('[data-select-row], [data-select-all]').forEach((r) => (r.checked = false));
            syncSelection();
        }

        // Tombol "Pilih semua" di matriks izin peran (konten modal, jadi ditangani di sini).
        const toggle = e.target.closest('[data-toggle-all]');
        if (toggle) {
            const boxes = toggle.closest('[data-module]').querySelectorAll('input[type=checkbox]');
            const allOn = [...boxes].every((b) => b.checked);
            boxes.forEach((b) => (b.checked = !allOn));
        }
    });

    /* ---------- Cari otomatis saat mengetik ---------- */
    const search = document.querySelector('[data-autosubmit]');
    if (search) {
        let timer;
        search.addEventListener('input', () => {
            clearTimeout(timer);
            timer = setTimeout(() => search.form.requestSubmit(), 450);
        });
        if (search.value && new URLSearchParams(location.search).has('q')) {
            search.focus();
            search.setSelectionRange(search.value.length, search.value.length);
        }
    }

    syncSelection();

    /* ---------- Pengingat tagihan: WhatsApp dibuka langsung oleh tautan, server hanya mencatat ---------- */
    document.addEventListener('click', (e) => {
        const link = e.target.closest('a[data-remind]');
        if (!link) return;

        const token = document.querySelector('meta[name="csrf-token"]')?.content || '';
        fetch(link.dataset.remind, {
            method: 'POST',
            keepalive: true,
            headers: { ...xhr, Accept: 'application/json', 'X-CSRF-TOKEN': token },
        })
            .then((res) => res.json().then((data) => ({ ok: res.ok, data })))
            .then(({ ok, data }) => window.toast?.(ok ? 'success' : 'error', ok ? 'Pengingat dicatat. Kirim pesannya di WhatsApp.' : data.message))
            .catch(() => {});
    });
})();
