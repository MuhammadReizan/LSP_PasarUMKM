import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';
import Swal from 'sweetalert2';
import 'sweetalert2/dist/sweetalert2.min.css';

window.Swal = Swal;
const csrf = document.querySelector('meta[name="csrf-token"]')?.content;

/* =========================================================================
 * 1. ALERT & TOAST
 *    Flash message dari server (session) ditampilkan sebagai toast.
 * ========================================================================= */
const Toast = Swal.mixin({
    toast: true,
    position: 'top-end',
    showConfirmButton: false,
    timer: 4000,
    timerProgressBar: true,
    showCloseButton: true,
    didOpen: (el) => {
        el.addEventListener('mouseenter', Swal.stopTimer);
        el.addEventListener('mouseleave', Swal.resumeTimer);
    },
});

const toastIcon = { success: 'success', error: 'error', warning: 'warning', info: 'info', danger: 'error' };
window.toast = (message, type = 'success') => Toast.fire({ icon: toastIcon[type] ?? 'info', title: message });

document.addEventListener('DOMContentLoaded', () => {
    const flash = window.__flash ?? {};
    Object.entries(flash).forEach(([type, message]) => message && window.toast(message, type));
});

/* =========================================================================
 * 2. ALERT SAAT APLIKASI BERMASALAH (sisi klien)
 *    - error JavaScript tak tertangani
 *    - request fetch gagal / server error
 *    - koneksi internet terputus
 * ========================================================================= */
let lastErrorAt = 0;
function problemAlert(message) {
    const now = Date.now();
    if (now - lastErrorAt < 5000) return; // hindari spam alert
    lastErrorAt = now;
    window.toast(message, 'error');
}
window.addEventListener('error', (e) => e.error && problemAlert('Terjadi kesalahan pada halaman. Coba muat ulang bila fitur tidak berfungsi.'));
window.addEventListener('unhandledrejection', () => problemAlert('Permintaan ke server gagal diproses. Periksa koneksi Anda.'));

window.addEventListener('offline', () => {
    Swal.fire({
        icon: 'warning',
        title: 'Koneksi terputus',
        text: 'Anda sedang offline. Perubahan tidak dapat disimpan sampai koneksi kembali.',
        toast: true,
        position: 'bottom',
        showConfirmButton: false,
        timer: undefined,
    });
});
window.addEventListener('online', () => {
    Swal.close();
    window.toast('Koneksi internet kembali tersambung.', 'success');
});

/** Wrapper fetch JSON dengan penanganan error terpusat. */
window.api = async (url, options = {}) => {
    const res = await fetch(url, {
        headers: { Accept: 'application/json', 'X-CSRF-TOKEN': csrf, 'X-Requested-With': 'XMLHttpRequest', ...(options.headers ?? {}) },
        ...options,
    });
    const data = await res.json().catch(() => ({}));
    if (res.status === 419) {
        problemAlert('Sesi Anda kedaluwarsa. Silakan muat ulang halaman.');
        throw new Error('csrf');
    }
    if (res.status >= 500) {
        problemAlert('Server sedang mengalami gangguan. Tim kami sudah menerima notifikasi.');
        throw new Error('server');
    }
    return { ok: res.ok, status: res.status, data };
};

/* =========================================================================
 * 3. KONFIRMASI AKSI (data-confirm) & PROMPT ALASAN PENOLAKAN (data-reject)
 * ========================================================================= */
document.addEventListener('submit', async (e) => {
    const form = e.target;
    if (form.dataset.confirmed) return;

    if (form.dataset.confirm) {
        e.preventDefault();
        const danger = form.dataset.variant === 'danger';
        const result = await Swal.fire({
            title: form.dataset.confirmTitle ?? 'Yakin?',
            text: form.dataset.confirm,
            icon: danger ? 'warning' : 'question',
            showCancelButton: true,
            confirmButtonText: form.dataset.confirmButton ?? 'Ya, lanjutkan',
            cancelButtonText: 'Batal',
            confirmButtonColor: danger ? '#e11d48' : '#1d714e',
            reverseButtons: true,
        });
        if (result.isConfirmed) submitOnce(form);
        return;
    }

    if (form.dataset.reject !== undefined) {
        e.preventDefault();
        const { value: reason } = await Swal.fire({
            title: form.dataset.rejectTitle ?? 'Tolak permintaan',
            input: 'textarea',
            inputLabel: 'Alasan penolakan (akan dikirim ke pembeli)',
            inputPlaceholder: 'Contoh: data alamat tidak lengkap…',
            inputAttributes: { maxlength: 500 },
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Tolak',
            cancelButtonText: 'Batal',
            confirmButtonColor: '#e11d48',
            reverseButtons: true,
            inputValidator: (v) => (!v || v.trim().length < 5 ? 'Alasan minimal 5 karakter.' : undefined),
        });
        if (reason) {
            let input = form.querySelector('input[name="reason"]');
            if (!input) {
                input = Object.assign(document.createElement('input'), { type: 'hidden', name: 'reason' });
                form.appendChild(input);
            }
            input.value = reason.trim();
            submitOnce(form);
        }
        return;
    }

    // cegah double submit pada semua form
    const btn = form.querySelector('[type="submit"]');
    if (btn && !form.hasAttribute('data-no-loading')) {
        setTimeout(() => {
            btn.disabled = true;
            btn.dataset.label = btn.innerHTML;
            btn.innerHTML = '<svg class="size-4 animate-spin" viewBox="0 0 24 24" fill="none"><circle cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" opacity=".25"/><path d="M22 12a10 10 0 0 0-10-10" stroke="currentColor" stroke-width="3" stroke-linecap="round"/></svg> Memproses…';
        }, 0);
    }
});

function submitOnce(form) {
    form.dataset.confirmed = '1';
    form.requestSubmit ? form.requestSubmit() : form.submit();
}

// kembalikan tombol bila user menekan "back" (bfcache)
window.addEventListener('pageshow', () => {
    document.querySelectorAll('[type="submit"][data-label]').forEach((btn) => {
        btn.disabled = false;
        btn.innerHTML = btn.dataset.label;
    });
});

/* =========================================================================
 * 4. KOMPONEN ALPINE
 * ========================================================================= */

/** Lonceng notifikasi dengan polling berkala (pseudo real-time). */
Alpine.data('notifier', (pollUrl, interval = 15000) => ({
    open: false,
    unread: 0,
    items: [],
    badges: {},
    cart: null,
    loaded: false,
    timer: null,
    init() {
        this.fetch(true);
        this.timer = setInterval(() => !document.hidden && this.fetch(), interval);
        document.addEventListener('visibilitychange', () => !document.hidden && this.fetch());
    },
    async fetch(first = false) {
        try {
            const res = await fetch(pollUrl, { headers: { Accept: 'application/json' } });
            if (!res.ok) return;
            const data = await res.json();
            if (!first && data.unread > this.unread && data.latest[0]) {
                window.toast(`${data.latest[0].title}: ${data.latest[0].message}`, data.latest[0].type);
            }
            this.unread = data.unread;
            this.items = data.latest;
            this.badges = data.badges ?? {};
            if (data.cart !== undefined) window.dispatchEvent(new CustomEvent('cart-updated', { detail: data.cart }));
            // badge sidebar admin ikut diperbarui dari satu sumber polling
            window.dispatchEvent(new CustomEvent('badges-updated', { detail: this.badges }));
            this.loaded = true;
        } catch {
            /* polling diam-diam; error koneksi ditangani event offline */
        }
    },
}));

/** Tombol tambah ke keranjang via AJAX. */
Alpine.data('addToCart', (url) => ({
    loading: false,
    qty: 1,
    async add() {
        this.loading = true;
        try {
            const { ok, data } = await window.api(url, { method: 'POST', body: JSON.stringify({ quantity: this.qty }), headers: { 'Content-Type': 'application/json' } });
            window.toast(data.message ?? (ok ? 'Berhasil' : 'Gagal'), ok ? 'success' : 'error');
            if (ok) window.dispatchEvent(new CustomEvent('cart-updated', { detail: data.count }));
        } finally {
            this.loading = false;
        }
    },
}));

/** Pratinjau gambar/video sebelum diunggah. */
Alpine.data('filePreview', (initial = null) => ({
    preview: initial,
    name: null,
    isVideo: false,
    pick(event) {
        const file = event.target.files[0];
        if (!file) return;
        const maxMb = Number(event.target.dataset.maxMb ?? 2);
        if (file.size > maxMb * 1024 * 1024) {
            window.toast(`Ukuran file maksimal ${maxMb} MB.`, 'error');
            event.target.value = '';
            return;
        }
        this.name = `${file.name} (${(file.size / 1024).toFixed(0)} KB)`;
        this.isVideo = file.type.startsWith('video/');
        this.preview = file.type === 'application/pdf' ? null : URL.createObjectURL(file);
    },
}));

/** Input harga dengan format ribuan otomatis. */
Alpine.data('rupiahInput', (value = '') => ({
    display: '',
    init() {
        this.display = this.format(String(value));
    },
    format(v) {
        const digits = v.replace(/\D/g, '');
        return digits ? Number(digits).toLocaleString('id-ID') : '';
    },
    onInput(e) {
        this.display = this.format(e.target.value);
    },
}));

/** Polling status pesanan: halaman detail memuat ulang otomatis bila admin mengubah status. */
Alpine.data('orderWatcher', (url, current) => ({
    init() {
        const timer = setInterval(async () => {
            if (document.hidden) return;
            try {
                const res = await fetch(url, { headers: { Accept: 'application/json' } });
                const data = await res.json();
                if (data.status !== current) {
                    clearInterval(timer);
                    await Swal.fire({ icon: 'info', title: 'Status pesanan diperbarui', text: `Status terbaru: ${data.label}`, confirmButtonColor: '#1d714e', confirmButtonText: 'Lihat' });
                    window.location.reload();
                }
            } catch {
                /* abaikan */
            }
        }, 20000);
    },
}));

/** Monitoring resource admin yang menyegarkan diri tiap 10 detik. */
Alpine.data('liveMetrics', (url) => ({
    checks: null,
    overall: null,
    time: null,
    init() {
        setInterval(() => !document.hidden && this.refresh(), 10000);
    },
    async refresh() {
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json' } });
            const data = await res.json();
            this.checks = data.checks;
            this.overall = data.overall;
            this.time = data.time;
            if (data.overall === 'error') window.toast('Monitoring: ada komponen sistem yang bermasalah!', 'error');
        } catch {
            /* abaikan */
        }
    },
}));

Alpine.plugin(collapse);
window.Alpine = Alpine;
Alpine.start();

/* =========================================================================
 * 5. GRAFIK DASHBOARD (Chart.js dimuat hanya jika ada canvas)
 * ========================================================================= */
const salesCanvas = document.getElementById('salesChart');
const statusCanvas = document.getElementById('statusChart');
if (salesCanvas || statusCanvas) {
    import('chart.js/auto').then(({ default: Chart }) => {
        Chart.defaults.font.family = "'Plus Jakarta Sans', sans-serif";
        Chart.defaults.color = '#78716c';

        if (salesCanvas) {
            const data = JSON.parse(salesCanvas.dataset.chart);
            const ctx = salesCanvas.getContext('2d');
            const gradient = ctx.createLinearGradient(0, 0, 0, 280);
            gradient.addColorStop(0, 'rgba(42,140,97,0.28)');
            gradient.addColorStop(1, 'rgba(42,140,97,0)');
            new Chart(ctx, {
                data: {
                    labels: data.map((d) => d.label),
                    datasets: [
                        { type: 'line', label: 'Omzet', data: data.map((d) => d.revenue), borderColor: '#2a8c61', backgroundColor: gradient, fill: true, cubicInterpolationMode: 'monotone', pointRadius: 2.5, pointBackgroundColor: '#2a8c61', pointHoverRadius: 5, borderWidth: 2.5, yAxisID: 'y' },
                        { type: 'bar', label: 'Pesanan', data: data.map((d) => d.orders), backgroundColor: 'rgba(220,95,40,0.18)', borderRadius: 6, yAxisID: 'y1', maxBarThickness: 18 },
                    ],
                },
                options: {
                    maintainAspectRatio: false,
                    interaction: { mode: 'index', intersect: false },
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#17201b',
                            padding: 12,
                            cornerRadius: 10,
                            callbacks: { label: (c) => (c.dataset.label === 'Omzet' ? ` Omzet: Rp ${c.parsed.y.toLocaleString('id-ID')}` : ` Pesanan: ${c.parsed.y}`) },
                        },
                    },
                    scales: {
                        x: { grid: { display: false } },
                        y: { beginAtZero: true, grid: { color: '#f0eeea' }, border: { display: false }, ticks: { callback: (v) => (v >= 1000 ? `${v / 1000}rb` : v) } },
                        y1: { beginAtZero: true, position: 'right', grid: { display: false }, border: { display: false }, ticks: { precision: 0 } },
                    },
                },
            });
        }

        if (statusCanvas) {
            const data = JSON.parse(statusCanvas.dataset.chart);
            const palette = { amber: '#f59e0b', sky: '#0ea5e9', violet: '#8b5cf6', indigo: '#6366f1', cyan: '#06b6d4', emerald: '#10b981', rose: '#f43f5e' };
            new Chart(statusCanvas, {
                type: 'doughnut',
                data: { labels: data.map((d) => d.label), datasets: [{ data: data.map((d) => d.total), backgroundColor: data.map((d) => palette[d.color]), borderWidth: 3, borderColor: '#fff' }] },
                options: { cutout: '68%', plugins: { legend: { display: false } } },
            });
        }
    });
}
