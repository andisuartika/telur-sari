import Swal from 'sweetalert2';

/**
 * Notifikasi kecil di pojok kanan atas (SweetAlert2 toast).
 * Dipakai untuk pesan flash dari server dan pesan dari form AJAX:
 *   window.toast('success' | 'error' | 'warning' | 'info', 'Pesan')
 */
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    showCloseButton: true,
    timerProgressBar: true,
    customClass: { popup: 'ts-toast' },
    didOpen: (el) => {
        el.addEventListener('mouseenter', Swal.stopTimer);
        el.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

window.toast = (icon, title) => {
    if (!title) return;
    Toast.fire({ icon, title, timer: icon === 'error' || icon === 'warning' ? 6000 : 3500 });
};

// Pesan flash dari session, ditaruh layout di <script type="application/json" id="flash-messages">.
const flash = document.getElementById('flash-messages');
if (flash) {
    try {
        const messages = JSON.parse(flash.textContent || '[]');
        // Satu per satu, supaya pesan kedua tidak menimpa yang pertama.
        messages.reduce((chain, [icon, text]) => chain.then(() => Toast.fire({ icon, title: text, timer: icon === 'error' ? 6000 : 3500 })), Promise.resolve());
    } catch {
        // abaikan data flash yang rusak
    }
}
