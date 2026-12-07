/* Pemilih lokasi (Leaflet + OpenStreetMap, tanpa API key). Dipakai di form master yang punya field peta. */
(() => {
    const fmt = (n) => (Math.round(n * 1e7) / 1e7).toString();
    const num = '(-?\\d{1,3}(?:\\.\\d+)?)';

    /** Ambil koordinat dari tautan Google Maps atau teks "lat, lng". */
    function parseCoords(text) {
        const patterns = [
            new RegExp(`@${num},\\s*${num}`),
            new RegExp(`!3d${num}!4d${num}`),
            new RegExp(`[?&](?:q|ll|query|destination)=${num}(?:,|%2C)\\s*${num}`),
            new RegExp(`^\\s*${num}\\s*[,;\\s]\\s*${num}\\s*$`),
        ];
        for (const re of patterns) {
            const m = text.match(re);
            if (m) {
                const lat = parseFloat(m[1]);
                const lng = parseFloat(m[2]);
                if (Math.abs(lat) <= 90 && Math.abs(lng) <= 180) return [lat, lng];
            }
        }
        return null;
    }

    function init(el) {
        const latInput = el.querySelector('[data-map-lat]');
        const lngInput = el.querySelector('[data-map-lng]');
        const msg = el.querySelector('[data-map-msg]');
        const center = JSON.parse(el.dataset.center);
        L.Icon.Default.imagePath = el.dataset.images + '/';

        const lat0 = parseFloat(latInput.value);
        const lng0 = parseFloat(lngInput.value);
        const has = !Number.isNaN(lat0) && !Number.isNaN(lng0);

        const map = L.map(el.querySelector('[data-map-canvas]'), { scrollWheelZoom: false }).setView(has ? [lat0, lng0] : center, has ? 15 : parseInt(el.dataset.zoom, 10));
        L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
            maxZoom: 19,
            attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
        }).addTo(map);

        let marker = null;

        function place(lat, lng, { pan = false } = {}) {
            if (!marker) {
                marker = L.marker([lat, lng], { draggable: true }).addTo(map);
                marker.on('dragend', () => {
                    const p = marker.getLatLng();
                    write(p.lat, p.lng);
                });
            } else {
                marker.setLatLng([lat, lng]);
            }
            if (pan) map.setView([lat, lng], Math.max(map.getZoom(), 15));
        }

        function write(lat, lng) {
            latInput.value = fmt(lat);
            lngInput.value = fmt(lng);
        }

        if (has) place(lat0, lng0);

        map.on('click', (e) => {
            msg.textContent = '';
            write(e.latlng.lat, e.latlng.lng);
            place(e.latlng.lat, e.latlng.lng);
        });

        const link = el.querySelector('[data-map-link]');
        const applyLink = () => {
            const text = link.value.trim();
            if (!text) return;
            const c = parseCoords(text);
            if (!c) {
                msg.textContent = /goo\.gl|maps\.app/.test(text)
                    ? 'Tautan pendek tidak bisa dibaca. Buka tautannya, lalu salin alamat lengkap dari browser, atau klik langsung di peta.'
                    : 'Koordinat tidak ditemukan di teks itu. Klik langsung di peta.';
                return;
            }
            msg.textContent = '';
            write(c[0], c[1]);
            place(c[0], c[1], { pan: true });
            link.value = '';
        };
        link.addEventListener('change', applyLink);
        link.addEventListener('paste', () => setTimeout(applyLink, 0));
        link.addEventListener('keydown', (e) => {
            if (e.key === 'Enter') {
                e.preventDefault();
                applyLink();
            }
        });

        el.querySelector('[data-map-locate]').addEventListener('click', () => {
            if (!navigator.geolocation) {
                msg.textContent = 'Browser ini tidak mendukung lokasi.';
                return;
            }
            navigator.geolocation.getCurrentPosition(
                (pos) => {
                    msg.textContent = '';
                    write(pos.coords.latitude, pos.coords.longitude);
                    place(pos.coords.latitude, pos.coords.longitude, { pan: true });
                },
                () => (msg.textContent = 'Lokasi tidak bisa diambil. Izinkan akses lokasi di browser, atau klik di peta.'),
            );
        });

        el.querySelector('[data-map-clear]').addEventListener('click', () => {
            latInput.value = '';
            lngInput.value = '';
            msg.textContent = '';
            if (marker) {
                map.removeLayer(marker);
                marker = null;
            }
        });

        // Peta di dalam modal dibuat saat modal sudah tampil, tapi ukurannya perlu dihitung ulang.
        setTimeout(() => map.invalidateSize(), 80);
    }

    window.initMapPickers = (root = document) => {
        if (typeof L === 'undefined') return;
        root.querySelectorAll('[data-map-picker]:not([data-ready])').forEach((el) => {
            el.dataset.ready = '1';
            init(el);
        });
    };

    window.initMapPickers();
})();
