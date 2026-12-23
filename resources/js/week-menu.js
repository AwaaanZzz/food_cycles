// Menu mingguan: choosing a day, making a new menu, and ticking off the shopping list.

import { cookHere } from './cooking';

const rupiah = (amount) => amount.toLocaleString('id-ID');
const DAYS = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];

/**
 * items:   [{ name, amount, price, have, bought, stored }], the shopping list; have = there was some at home, stored = put in the pantry
 * foods:   per day the drawings of its ingredients
 * saveUrl: remembers the ticks; ask: open the form again, because something in it was wrong
 */
export default ({ title, day, items, foods, saveUrl, budget, servings, ask }) => ({
    day,
    items,
    budget,
    servings,
    problem: '',
    notice: '',
    copied: false,
    cooking: false,
    busy: false,
    filling: 0, // how many days have a dish while the menu is being made

    init() {
        // Coming back with the browser's back button must not show the animation forever
        window.addEventListener('pageshow', (event) => event.persisted && (this.busy = this.cooking = false));
        if (ask) this.$refs.sheet.showPopover();
    },

    choose(day) {
        this.day = day;
        // On narrow screens the card is below the shelves
        if (window.matchMedia('(max-width: 69.99rem)').matches) this.$refs.card.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    // ---------- A new menu ----------
    get budgetText() {
        return this.budget ? rupiah(this.budget) : '';
    },

    set budgetText(text) {
        this.budget = Number(text.replace(/\D/g, '').slice(0, 7));
        this.problem = '';
    },

    make(event) {
        if (this.busy) return event.preventDefault();
        if (this.budget < 50000 || this.budget > 5000000) {
            this.problem = 'Isi anggaran antara Rp 50.000 dan Rp 5.000.000.';
            this.$refs.budget.focus();
            return event.preventDefault();
        }
        this.$refs.sheet?.hidePopover();
        this.filling = 0;
        this.busy = true;
        window.scrollTo({ top: 0, behavior: 'smooth' });
        this.$nextTick(() => cookHere(this.$refs.cooking, ['ayam', 'sawi', 'telur', 'wortel'].map((art) => ({ art }))));
        const fill = () => {
            if (!this.busy || this.filling >= DAYS.length) return;
            this.filling++;
            setTimeout(fill, 1700);
        };
        setTimeout(fill, 600);
    },

    // The recipe for the chosen day
    cook(event) {
        if (this.cooking) return event.preventDefault();
        this.$refs.card.style.minHeight = `${this.$refs.card.offsetHeight}px`; // keep the page from jumping
        this.cooking = true;
        this.$nextTick(() => {
            this.$refs.cooking.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            cookHere(this.$refs.cooking, [...new Set(foods[this.day])].map((art) => ({ art })));
        });
    },

    get waiting() {
        if (this.cooking) return 'Menulis takaran dan langkah memasaknya.';
        if (this.filling >= DAYS.length) return 'Menghitung daftar belanjanya.';
        return `Memilih menu hari ${DAYS[this.filling]}.`;
    },

    // ---------- Shopping ----------
    rupiah,

    sum: (list) => list.reduce((total, { price }) => total + price, 0),

    get missing() {
        return this.items.filter(({ bought, have }) => !bought && !have);
    },

    get toBuy() {
        return this.sum(this.missing);
    },

    get inBasket() {
        return this.sum(this.items.filter(({ bought }) => bought));
    },

    get atHome() {
        return this.sum(this.items.filter(({ bought, have }) => have && !bought));
    },

    // Bought, but not in the pantry yet
    get fresh() {
        return this.items.filter(({ bought, stored }) => bought && !stored);
    },

    get list() {
        const lines = this.missing.map(({ name, amount, price }) => `☐ ${name}${amount ? ` (${amount})` : ''}${price ? ` - Rp ${rupiah(price)}` : ''}`);
        return `🛒 Belanja seminggu: ${title}\n\n${lines.join('\n')}\n\nPerkiraan total: Rp ${rupiah(this.toBuy)}\n\nDari FoodCycle`;
    },

    async save() {
        this.notice = '';
        const bought = this.items.flatMap((item, i) => (item.bought ? [i] : []));
        try {
            const response = await fetch(saveUrl, {
                method: 'PATCH',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content },
                body: JSON.stringify({ bought }),
            });
            if (!response.ok) throw new Error(`HTTP ${response.status}`);
        } catch {
            this.notice = 'Centangnya belum tersimpan. Cek koneksimu, lalu centang lagi.';
        }
    },

    async copy() {
        try {
            await navigator.clipboard.writeText(this.list);
        } catch {
            window.prompt('Salin daftar belanja ini:', this.list);
        }
        this.copied = true;
        setTimeout(() => (this.copied = false), 2500);
    },
});
