/* Dropdown dengan pencarian untuk <select data-combobox>, dan bisa menambah opsi baru bila tidak ada.
   data-cb-align="end"  : panel rata kanan (untuk pilihan kecil di tepi kanan, mis. baris per halaman).
   data-create="local"  : opsi baru hanya berupa teks (disimpan bersama form).
   data-create="<url>"  : opsi baru dibuat di server lewat POST {name} dan dibalas {value, label}. */
(() => {
    const csrf = () => document.querySelector('meta[name=csrf-token]')?.content;
    const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

    function enhance(select) {
        select.dataset.cbReady = '1';
        select.classList.add('hidden');

        const createMode = select.dataset.create || '';
        const createLabel = select.dataset.createLabel || 'opsi';
        const createField = select.dataset.createField || 'name';

        const wrap = document.createElement('div');
        wrap.className = 'relative';
        wrap.innerHTML = `
            <button type="button" data-cb-trigger aria-haspopup="listbox" aria-expanded="false"
                    class="${select.className.replace(/\bhidden\b/, '').replace(/\bform-select\b/, '')} flex items-center justify-between gap-2 text-start cursor-pointer">
                <span data-cb-label class="truncate"></span>
                <i class="ri-arrow-down-s-line text-slate-400 shrink-0"></i>
            </button>
            <div data-cb-panel class="hidden absolute ${select.dataset.cbAlign === 'end' ? 'inset-e-0' : 'inset-s-0'} top-full mt-1 w-full min-w-44 z-50 rounded-lg border border-gray-200 bg-white shadow-lg">
                <div class="p-2 border-b border-gray-100">
                    <input type="text" data-cb-search autocomplete="off" placeholder="Cari ${esc(createLabel)}..."
                           class="form-input w-full py-1.5 px-3 text-sm rounded-md outline-none border border-gray-200 focus:border-primary focus:ring-0">
                </div>
                <ul data-cb-list role="listbox" class="max-h-56 overflow-y-auto py-1 m-0 list-none ps-0"></ul>
                <p data-cb-msg class="px-3 pb-2 m-0 text-xs text-rose-600 empty:hidden"></p>
            </div>`;
        select.after(wrap);

        const trigger = wrap.querySelector('[data-cb-trigger]');
        const label = wrap.querySelector('[data-cb-label]');
        const panel = wrap.querySelector('[data-cb-panel]');
        const search = wrap.querySelector('[data-cb-search]');
        const list = wrap.querySelector('[data-cb-list]');
        const msg = wrap.querySelector('[data-cb-msg]');
        let items = [];
        let active = 0;

        const options = () => [...select.options].map((o) => ({ value: o.value, text: o.textContent.trim() }));

        function syncLabel() {
            const cur = select.selectedOptions[0];
            const empty = !cur || cur.value === '';
            label.textContent = empty ? cur?.textContent.trim() || 'Pilih...' : cur.textContent.trim();
            label.classList.toggle('text-slate-400', empty);
        }

        function render() {
            const q = search.value.trim();
            const needle = q.toLowerCase();
            const all = options();
            items = all
                .filter((o) => (o.value === '' ? q === '' : o.text.toLowerCase().includes(needle)))
                .map((o) => ({ type: 'option', ...o }));

            const exact = all.some((o) => o.text.toLowerCase() === needle);
            if (createMode && q !== '' && !exact) items.push({ type: 'create', text: q });

            active = Math.max(0, items.findIndex((i) => i.type === 'option' && i.value === select.value));
            if (q !== '') active = 0;

            list.innerHTML = items.length
                ? items
                      .map((i, n) =>
                          i.type === 'create'
                              ? `<li role="option" data-i="${n}" class="px-3 py-2 cursor-pointer text-sm text-primary font-semibold border-t border-gray-100"><i class="ri-add-line me-1"></i>Tambah ${esc(createLabel)} "${esc(i.text)}"</li>`
                              : `<li role="option" data-i="${n}" aria-selected="${i.value === select.value}" class="px-3 py-2 cursor-pointer text-sm flex items-center justify-between gap-2 ${i.value === '' ? 'text-slate-400' : ''}"><span class="truncate">${esc(i.text)}</span>${i.value === select.value && i.value !== '' ? '<i class="ri-check-line text-primary"></i>' : ''}</li>`,
                      )
                      .join('')
                : `<li class="px-3 py-3 text-sm text-slate-400">Tidak ada hasil.</li>`;
            paint();
        }

        function paint() {
            list.querySelectorAll('[data-i]').forEach((li) => {
                const on = Number(li.dataset.i) === active;
                li.classList.toggle('bg-indigo-50', on);
                if (on) li.scrollIntoView({ block: 'nearest' });
            });
        }

        function open() {
            panel.classList.remove('hidden');
            trigger.setAttribute('aria-expanded', 'true');
            search.value = '';
            msg.textContent = '';
            render();
            search.focus();
        }

        function close() {
            panel.classList.add('hidden');
            trigger.setAttribute('aria-expanded', 'false');
        }

        function choose(value) {
            select.value = value;
            select.dispatchEvent(new Event('change', { bubbles: true }));
            syncLabel();
            close();
            trigger.focus();
        }

        function addOption(value, text) {
            const opt = new Option(text, value, true, true);
            select.add(opt);
            choose(String(value));
        }

        async function create(text) {
            if (createMode === 'local') return addOption(text, text);

            msg.textContent = '';
            try {
                const res = await fetch(createMode, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ [createField]: text }),
                });
                const data = await res.json().catch(() => ({}));
                if (!res.ok) {
                    msg.textContent = data.errors?.[createField]?.[0] || data.message || 'Gagal menambah opsi.';
                    return;
                }
                addOption(data.value, data.label);
            } catch {
                msg.textContent = 'Tidak bisa terhubung ke server.';
            }
        }

        function pick(i) {
            const item = items[i];
            if (!item) return;
            item.type === 'create' ? create(item.text) : choose(item.value);
        }

        trigger.addEventListener('click', () => (panel.classList.contains('hidden') ? open() : close()));
        search.addEventListener('input', render);
        list.addEventListener('mousedown', (e) => {
            const li = e.target.closest('[data-i]');
            if (li) {
                e.preventDefault();
                pick(Number(li.dataset.i));
            }
        });
        list.addEventListener('mousemove', (e) => {
            const li = e.target.closest('[data-i]');
            if (li && Number(li.dataset.i) !== active) {
                active = Number(li.dataset.i);
                paint();
            }
        });

        wrap.addEventListener('keydown', (e) => {
            if (panel.classList.contains('hidden')) {
                if (['ArrowDown', 'Enter', ' '].includes(e.key) && e.target === trigger) {
                    e.preventDefault();
                    open();
                }
                return;
            }
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                active = (active + (e.key === 'ArrowDown' ? 1 : -1) + items.length) % Math.max(items.length, 1);
                paint();
            } else if (e.key === 'Enter') {
                e.preventDefault();
                pick(active);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                e.stopPropagation(); // jangan ikut menutup modal
                close();
                trigger.focus();
            } else if (e.key === 'Tab') {
                close();
            }
        });

        document.addEventListener('click', (e) => {
            if (!wrap.isConnected) return;
            if (!wrap.contains(e.target)) close();
        });

        select.addEventListener('change', syncLabel);
        syncLabel();

        // Label <label for=id> membuka dropdown, seperti pada select biasa.
        document.querySelectorAll(`label[for="${select.id}"]`).forEach((l) => l.addEventListener('click', (e) => {
            e.preventDefault();
            trigger.focus();
        }));
    }

    window.initComboboxes = (root = document) => {
        root.querySelectorAll('select[data-combobox]:not([data-cb-ready])').forEach(enhance);
    };

    window.initComboboxes();
})();
