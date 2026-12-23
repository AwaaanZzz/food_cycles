// Stok dapur: a fridge and a cupboard that open, and a pot for what is ticked on their shelves.

import { cookInWindow } from './cooking';

const KEEP = 'pantry-stay';
const lower = (name) => (/^\p{Lu}{2}/u.test(name) ? name : name.charAt(0).toLowerCase() + name.slice(1)); // keep "ABC" as it is
const upper = (text) => text.charAt(0).toUpperCase() + text.slice(1);

// The same wording as PantryShelf::phrase()
const phrase = (names, most) => {
    const all = names.length > most ? [...names.slice(0, most - 1), `${names.length - most + 1} bahan lain`] : names;
    return all.length < 3 ? all.join(' dan ') : `${all.slice(0, -1).join(', ')}, dan ${all.at(-1)}`;
};

export default ({ items, picked, name, due, ask }) => ({
    picked,
    name,
    due,
    busy: false,
    problem: '',
    fridge: false,
    cupboard: false,
    still: false, // no moving doors
    tab: 0, // phones: 0 = fridge, 1 = cupboard
    cookerInView: true,

    init() {
        // Coming back with the browser's back button must not leave the pot cooking
        window.addEventListener('pageshow', (event) => event.persisted && (this.busy = false));
        this.$watch('picked', () => {
            this.problem = '';
            if (!this.picked.length) this.$refs.pot.hidePopover();
        });
        new IntersectionObserver(([cooker]) => (this.cookerInView = cooker.isIntersecting), { threshold: 0.6 }).observe(this.$refs.cooker);

        if (!this.restore()) {
            setTimeout(() => (this.fridge = true), 500);
            setTimeout(() => (this.cupboard = true), 850);
        }
        if (ask) this.$refs.add.showPopover();
    },

    // After a small change the page opens again as it was: same place, same pot, doors already open
    restore() {
        const kept = JSON.parse(sessionStorage.getItem(KEEP) ?? 'null');
        sessionStorage.removeItem(KEEP);
        if (!kept || Date.now() - kept.at > 30000) return false;

        const urgent = picked.filter((id) => !kept.soon.includes(id)); // got its date just now
        this.picked = [...new Set([...kept.picked, ...urgent])].filter((id) => items.some((item) => item.id === id));
        this.still = this.fridge = this.cupboard = true;
        this.$nextTick(() => {
            this.$refs.track.scrollTo({ left: kept.tab * this.$refs.track.clientWidth, behavior: 'instant' });
            window.scrollTo({ top: kept.top, behavior: 'instant' });
            setTimeout(() => (this.still = false), 100);
        });
        return true;
    },

    // ---------- Phones: the fridge and the cupboard side by side ----------
    slide(tab) {
        this.$refs.track.scrollTo({ left: tab * this.$refs.track.clientWidth, behavior: 'smooth' });
    },

    look() {
        const { scrollLeft, clientWidth } = this.$refs.track;
        this.tab = Math.round(scrollLeft / clientWidth);
    },

    // Wider screens: the date form opens next to its button instead of at the bottom
    place({ target: sheet, newState }) {
        sheet.removeAttribute('style');
        if (newState !== 'open' || !window.matchMedia('(min-width: 48rem)').matches) return;

        const button = document.querySelector(`[popovertarget="${sheet.id}"]`).getBoundingClientRect();
        const { offsetWidth: width, offsetHeight: height } = sheet;
        const left = Math.min(Math.max(12, button.left + button.width / 2 - width / 2), document.documentElement.clientWidth - width - 12);
        const top = button.bottom + height + 24 < window.innerHeight ? button.bottom + 12 : button.top - height - 12;
        Object.assign(sheet.style, { position: 'absolute', inset: 'auto', margin: 0, left: `${left + window.scrollX}px`, top: `${Math.max(12, top) + window.scrollY}px` });
    },

    // ---------- The pot ----------
    get chosen() {
        return this.picked.map((id) => items.find((item) => item.id === id)).filter(Boolean);
    },

    // One entry per ingredient, also when it is on the shelves twice
    get names() {
        return [...new Map(this.chosen.map((item) => [item.name.trim().toLowerCase(), item.name])).values()];
    },

    get foods() {
        return [...new Set(this.chosen.map((item) => item.art))].slice(0, 4);
    },

    get ingredients() {
        return this.names.join(', ');
    },

    get says() {
        if (this.busy) return 'Sedang diracik, resepnya muncul sebentar lagi.';
        if (this.problem) return this.problem;
        return this.names.length ? upper(phrase(this.names.map(lower), 5)) : 'Ketuk bahan untuk memasukkannya.';
    },

    get cookLabel() {
        if (this.busy) return 'Tunggu sebentar';
        return this.names.length ? `Masak ${this.names.length} bahan` : 'Masak';
    },

    cook(event) {
        if (this.busy) return event.preventDefault();
        if (this.ingredients.length > 500) {
            this.problem = 'Bahannya terlalu banyak. Keluarkan beberapa dulu.';
            return event.preventDefault();
        }
        this.busy = true;
        this.$refs.pot.hidePopover();
        cookInWindow(
            [...new Map(this.chosen.map((item) => [item.art, item])).values()].map(({ id, art }) => {
                const from = this.$root.querySelector(`.rack-check[value="${id}"]`)?.closest('.rack-item').querySelector('.rack-art > span');
                return { art, from: from?.closest('[inert]') ? null : from }; // not through a closed door
            }),
        );
    },

    used(event) {
        if (!confirm(`${upper(phrase(this.names.map(lower), 5))} sudah habis? Bahan ini akan dihapus dari stok.`)) event.preventDefault();
    },

    stay(event) {
        if (event.defaultPrevented || !('stay' in event.target.dataset)) return;
        try {
            sessionStorage.setItem(KEEP, JSON.stringify({ at: Date.now(), top: window.scrollY, picked: this.picked, soon: picked, tab: this.tab }));
        } catch {
            // Without storage the page just opens at the top
        }
    },
});
