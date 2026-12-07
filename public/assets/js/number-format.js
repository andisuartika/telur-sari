/* Input angka dengan pemisah ribuan (1.234.567). Pakai atribut data-thousands pada input teks.
   Nilai yang dikirim ke server tetap angka polos: titik dibuang saat form dikirim. */
(() => {
    const digits = (s) => String(s ?? '').replace(/\D/g, '');
    const fmt = (s) => {
        const d = digits(s).replace(/^0+(?=\d)/, '');
        return d === '' ? '' : d.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    };

    function prepare(el) {
        if (el.dataset.thousandsReady) return;
        el.dataset.thousandsReady = '1';
        el.type = 'text';
        el.inputMode = 'numeric';
        el.autocomplete = 'off';
        el.value = fmt(el.value);
    }

    const scan = (root = document) => root.querySelectorAll?.('input[data-thousands]').forEach(prepare);

    document.addEventListener('input', (e) => {
        const el = e.target;
        if (!el.matches?.('input[data-thousands]')) return;
        const caret = el.selectionStart ?? el.value.length;
        const before = digits(el.value.slice(0, caret)).length;
        el.value = fmt(el.value);
        let pos = 0;
        for (let seen = 0; pos < el.value.length && seen < before; pos++) if (/\d/.test(el.value[pos])) seen++;
        el.setSelectionRange?.(pos, pos);
    });

    // Sebelum dikirim (juga untuk kiriman AJAX), buang titiknya. Fase capture: jalan lebih dulu dari penangan lain.
    document.addEventListener('submit', (e) => {
        e.target.querySelectorAll?.('input[data-thousands]').forEach((el) => (el.value = digits(el.value)));
    }, true);

    // Dikirim ulang karena galat validasi: tampilkan lagi dengan titik.
    document.addEventListener('submit', (e) => {
        const form = e.target;
        setTimeout(() => form.querySelectorAll?.('input[data-thousands]').forEach((el) => (el.value = fmt(el.value))), 0);
    });

    new MutationObserver((list) => list.forEach((m) => m.addedNodes.forEach((n) => n.nodeType === 1 && (n.matches?.('input[data-thousands]') ? prepare(n) : scan(n))))).observe(document.documentElement, { childList: true, subtree: true });

    window.formatThousands = fmt;
    scan();
})();
