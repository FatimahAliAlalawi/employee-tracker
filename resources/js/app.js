/*
 * سكربت الواجهة الرئيسي.
 * - Alpine.js: للقوائم المنسدلة والنوافذ (dialogs) والتبويبات.
 * - tracker.post(): طلب fetch مع CSRF ويعيد JSON.
 * - attendance(): مكوّن Alpine لزر الحضور/الانصراف (يطلب الموقع GPS ثم يرسل للخادم).
 * - kanban(): سحب وإفلات بطاقات المهام بين الأعمدة (يرسل الحالة الجديدة للخادم).
 * - الوضع الداكن: يُحفظ في localStorage بالمفتاح "theme".
 */
import Alpine from 'alpinejs';
import collapse from '@alpinejs/collapse';

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content;

window.tracker = {
    async post(url, data = {}) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
            body: JSON.stringify(data),
        });
        const json = await res.json().catch(() => ({}));
        if (!res.ok) throw new Error(json.message || 'حدث خطأ غير متوقع');
        return json;
    },
    toggleTheme() {
        const dark = document.documentElement.classList.toggle('dark');
        localStorage.setItem('theme', dark ? 'dark' : 'light');
    },
};

/* الحضور: يحاول جلب الموقع (مهلة 10 ثوانٍ)، وإذا فشل يرسل بدون إحداثيات ويقرر الخادم */
Alpine.data('attendance', (checkInUrl, checkOutUrl) => ({
    loading: false,
    message: '',
    error: false,
    getPosition() {
        return new Promise((resolve) => {
            if (!navigator.geolocation) return resolve({});
            navigator.geolocation.getCurrentPosition(
                (p) => resolve({ lat: p.coords.latitude, lng: p.coords.longitude }),
                () => resolve({}),
                { enableHighAccuracy: true, timeout: 10000 },
            );
        });
    },
    async submit(type) {
        this.loading = true;
        this.message = 'جارٍ تحديد الموقع...';
        this.error = false;
        try {
            const pos = await this.getPosition();
            const res = await window.tracker.post(type === 'in' ? checkInUrl : checkOutUrl, pos);
            this.message = res.message;
            setTimeout(() => location.reload(), 900);
        } catch (e) {
            this.error = true;
            this.message = e.message;
        } finally {
            this.loading = false;
        }
    },
}));

/* لوحة Kanban */
Alpine.data('kanban', (urlTemplate) => ({
    dragging: null,
    over: null,
    start(e, id) { this.dragging = id; e.dataTransfer.effectAllowed = 'move'; },
    async drop(e, status) {
        const card = document.getElementById('task-card-' + this.dragging);
        const col = e.currentTarget.querySelector('[data-cards]');
        this.over = null;
        if (!card || card.parentElement === col) return;
        col.prepend(card);
        try {
            const res = await window.tracker.post(urlTemplate.replace('__ID__', this.dragging), { status });
            // الخادم قد يحوّل الحالة (مثلاً: الموظف يسحب إلى "مكتملة" ⇒ تُحفظ "بانتظار المراجعة")
            // لذلك ننقل البطاقة إلى عمود الحالة الفعلية المحفوظة
            const saved = res.task?.status;
            if (saved && saved !== status) {
                document.querySelector(`[data-status="${saved}"] [data-cards]`)?.prepend(card);
            }
        } catch (err) {
            alert(err.message);
            location.reload();
        }
    },
}));

window.Alpine = Alpine;
Alpine.plugin(collapse);
Alpine.start();
