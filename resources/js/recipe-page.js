// One recipe: ticking the shopping receipt, cooking step by step, saving, sharing and rating.

import { cookInWindow } from './cooking';

const rupiah = (amount) => amount.toLocaleString('id-ID');

async function post(url, body = {}) {
    const response = await fetch(url, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            Accept: 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content,
        },
        body: JSON.stringify(body),
    });
    if (!response.ok) throw new Error(`HTTP ${response.status}`);
    return response.json();
}

/**
 * items:     [{ name, amount, price, have }], other: costs that belong to no ingredient, total: everything together
 * steps:     number of cooking steps
 * urls:      { save, share, community }, missing where the viewer may not do it
 * shareUrl:  public link if there is one; readOnly: the viewer does not own this recipe
 */
export default ({ title, items, other, total, steps, urls, shareUrl, readOnly, saved, listed, rating }) => ({
    items,
    step: 0,
    saved,
    listed,
    shareUrl,
    rating,
    menu: false,
    remaking: false, // another recipe from the same input is on its way
    copied: '', // 'link' or 'list', for a moment after copying
    notice: '',

    init() {
        window.addEventListener('pageshow', (event) => event.persisted && (this.remaking = false));
    },

    // ---------- Receipt ----------
    get missing() {
        return this.items.filter(({ have }) => !have);
    },

    get toBuy() {
        return this.missing.length ? this.missing.reduce((sum, { price }) => sum + price, other) : 0;
    },

    get atHome() {
        return total - this.toBuy;
    },

    get list() {
        const lines = this.missing.map(({ name, amount, price }) => `☐ ${name}${amount ? ` (${amount})` : ''}${price ? ` - Rp ${rupiah(price)}` : ''}`);
        const sum = this.toBuy ? `\n\nPerkiraan total: Rp ${rupiah(this.toBuy)}` : '';
        return `🛒 Daftar belanja: ${title}\n\n${lines.join('\n')}${sum}\n\nDari FoodCycle`;
    },

    rupiah,

    remake(event) {
        if (this.remaking) return event.preventDefault();
        this.remaking = true;
        cookInWindow(JSON.parse(event.target.dataset.foods).map((art) => ({ art })));
    },

    // ---------- Cooking ----------
    start() {
        if (this.step >= steps) this.step = 0;
        this.$refs.steps.scrollIntoView({ behavior: 'smooth' });
    },

    go(step) {
        this.step = step;
        // Keep the current step in view, and the keyboard on its button
        this.$nextTick(() => {
            const current = this.$refs.steps.querySelector('[data-state="now"], [data-finished]');
            current?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            current?.querySelector('[data-next]')?.focus({ preventScroll: true });
        });
    },

    state(step) {
        if (step < this.step) return 'done';
        return step === this.step ? 'now' : 'todo';
    },

    get progress() {
        return this.step >= steps ? 'Semua langkah selesai' : `Langkah ${this.step + 1} dari ${steps}`;
    },

    // ---------- Buttons ----------
    async attempt(action) {
        this.notice = '';
        try {
            await action();
        } catch {
            this.notice = 'Belum berhasil. Cek koneksimu, lalu coba lagi.';
        }
    },

    toggleSaved() {
        return this.attempt(async () => (this.saved = (await post(urls.save)).is_saved));
    },

    toggleListed() {
        return this.attempt(async () => (this.listed = (await post(urls.community)).is_community));
    },

    share() {
        return this.attempt(async () => {
            const url = readOnly ? window.location.href : (this.shareUrl ??= (await post(urls.share, { action: 'enable' })).url);
            // Share sheet on phones (WhatsApp and others), otherwise copy the link
            if (navigator.share) {
                try {
                    await navigator.share({ title, text: 'Coba resep ini dari FoodCycle!', url });
                    return;
                } catch (error) {
                    if (error.name === 'AbortError') return;
                }
            }
            await this.copy(url, 'link');
        });
    },

    stopSharing() {
        if (!confirm('Matikan tautan publik? Orang yang sudah menerima tautannya tidak bisa membukanya lagi.')) return;
        return this.attempt(async () => {
            await post(urls.share, { action: 'disable' });
            this.shareUrl = null;
            this.menu = false;
        });
    },

    async copy(text, what) {
        try {
            await navigator.clipboard.writeText(text);
        } catch {
            window.prompt('Salin teks ini:', text);
        }
        this.copied = what;
        setTimeout(() => (this.copied = ''), 2500);
    },
});
