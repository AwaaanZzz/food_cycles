// Stok dapur: what is ticked on the racks goes into the pot.

const KEEP = 'pantry-stay';
const lower = (name) => (/^\p{Lu}{2}/u.test(name) ? name : name.charAt(0).toLowerCase() + name.slice(1)); // keep "ABC" as it is
const upper = (text) => text.charAt(0).toUpperCase() + text.slice(1);

// The same wording as PantryShelf::phrase()
const phrase = (names, most) => {
    const all = names.length > most ? [...names.slice(0, most - 1), `${names.length - most + 1} bahan lain`] : names;
    return all.length < 3 ? all.join(' dan ') : `${all.slice(0, -1).join(', ')}, dan ${all.at(-1)}`;
};

export default ({ items, picked, name, due }) => ({
    picked,
    name,
    due,
    busy: false,
    problem: '',

    init() {
        // Coming back with the browser's back button must not leave the pot cooking
        window.addEventListener('pageshow', (event) => event.persisted && (this.busy = false));
        this.$watch('picked', () => (this.problem = ''));

        // After a small change the page opens again where it was, with the same pot
        const kept = JSON.parse(sessionStorage.getItem(KEEP) ?? 'null');
        sessionStorage.removeItem(KEEP);
        if (kept && Date.now() - kept.at < 30000) {
            const urgent = picked.filter((id) => !kept.soon.includes(id)); // got its date just now
            this.picked = [...new Set([...kept.picked, ...urgent])].filter((id) => items.some((item) => item.id === id));
            window.scrollTo({ top: kept.top, behavior: 'instant' });
        }
        if (this.$refs.add.querySelector('[role=alert]')) this.$refs.add.scrollIntoView({ block: 'nearest', behavior: 'instant' });
    },

    get chosen() {
        return this.picked.map((id) => items.find((item) => item.id === id)).filter(Boolean);
    },

    // One entry per ingredient, also when it is on the racks twice
    get names() {
        return [...new Map(this.chosen.map((item) => [item.name.trim().toLowerCase(), item.name])).values()];
    },

    get foods() {
        return [...new Set(this.chosen.map((item) => item.art))].slice(0, 4);
    },

    get ingredients() {
        return this.names.join(', ');
    },

    get title() {
        if (this.busy) return 'Sedang diracik';
        return this.names.length ? 'Masuk panci' : 'Pancinya kosong';
    },

    get says() {
        if (this.busy) return 'Resepnya muncul sebentar lagi.';
        if (this.problem) return this.problem;
        return this.names.length ? upper(phrase(this.names.map(lower), 5)) : 'Ketuk bahan di rak untuk memasukkannya.';
    },

    cook(event) {
        if (this.busy) return event.preventDefault();
        if (this.ingredients.length > 500) {
            this.problem = 'Bahannya terlalu banyak. Keluarkan beberapa dulu.';
            return event.preventDefault();
        }
        this.busy = true;
    },

    used(event) {
        if (!confirm(`${upper(phrase(this.names.map(lower), 5))} sudah habis? Bahan ini akan dihapus dari stok.`)) event.preventDefault();
    },

    stay(event) {
        if (event.defaultPrevented || !('stay' in event.target.dataset)) return;
        try {
            sessionStorage.setItem(KEEP, JSON.stringify({ at: Date.now(), top: window.scrollY, picked: this.picked, soon: picked }));
        } catch {
            // Without storage the page just opens at the top
        }
    },
});
