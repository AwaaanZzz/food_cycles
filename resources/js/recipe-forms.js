// Dashboard: the fridge shelf and the three recipe forms (ingredients, budget, photo) on the card beside it.

import { cookHere } from './cooking';

const phone = window.matchMedia('(max-width: 39.99rem)'); // here the stock is in the form, not in the stall

const same = (a, b) => a.toLowerCase() === b.toLowerCase();

// Shrink big phone photos before upload: faster upload, faster AI, less quota
function compress(file, maxSide, quality) {
    return new Promise((resolve, reject) => {
        const img = new Image();
        const url = URL.createObjectURL(file);
        img.onload = () => {
            URL.revokeObjectURL(url);
            const scale = Math.min(1, maxSide / Math.max(img.width, img.height));
            const canvas = document.createElement('canvas');
            canvas.width = Math.round(img.width * scale);
            canvas.height = Math.round(img.height * scale);
            canvas.getContext('2d').drawImage(img, 0, 0, canvas.width, canvas.height);
            canvas.toBlob(
                (blob) =>
                    blob
                        ? resolve(new File([blob], `${file.name.replace(/\.\w+$/, '')}.jpg`, { type: 'image/jpeg' }))
                        : reject(new Error('toBlob failed')),
                'image/jpeg',
                quality,
            );
        };
        img.onerror = () => {
            URL.revokeObjectURL(url);
            reject(new Error('decode failed'));
        };
        img.src = url;
    });
}

/**
 * stock:    [{ name, note, soon }], the whole pantry in shelf order
 * soon:     names to cook first
 * mode:     'FCAI' (ingredients), 'FCBB' (budget) or 'FBPB' (photo)
 * picked:   names already in the ingredient field
 * words:    { drawing: 'word|word' }, see FoodArt
 */
export default ({ stock = [], soon = [], mode = 'FCAI', picked = [], budget = 25000, servings = 2, words = {} }) => ({
    mode,
    picked: [...picked],
    budget,
    servings,
    word: '',
    open: false,
    active: 0,
    problem: '',
    preview: null,
    busy: false,

    init() {
        // Coming back with the browser's back button must not show the cooking animation forever
        window.addEventListener('pageshow', (event) => event.persisted && (this.busy = false));
    },

    // ---------- Ingredients ----------
    get hint() {
        if (this.picked.length) return 'Ketik bahan lain';
        return phone.matches ? 'Ketik bahan, atau pilih di bawah' : 'Ketuk bahan di rak, atau ketik di sini';
    },

    has(name) {
        return this.picked.some((other) => same(other, name));
    },

    add(...names) {
        names
            .map((name) => name.trim())
            .filter((name) => name && !this.has(name))
            .forEach((name) => this.picked.push(name));
        this.word = '';
        this.active = 0;
        this.problem = '';
    },

    remove(name) {
        this.picked = this.picked.filter((other) => !same(other, name));
    },

    toggle(name) {
        this.mode = 'FCAI';
        this.has(name) ? this.remove(name) : this.add(name);
    },

    useSoon() {
        this.mode = 'FCAI';
        this.add(...soon);
        // On narrow screens the form is below the shelf
        if (window.matchMedia('(max-width: 69.99rem)').matches) {
            this.$refs.card.scrollIntoView({ behavior: 'smooth' });
        }
    },

    // Suggestions while typing: up to four matches from the stock, then the word itself
    get hits() {
        const word = this.word.trim();
        if (!word) return [];

        const low = word.toLowerCase();
        const starts = ({ name }) => name.toLowerCase().startsWith(low);
        const found = stock
            .filter(({ name }) => name.toLowerCase().includes(low) && !this.has(name))
            .sort((a, b) => starts(b) - starts(a))
            .slice(0, 4)
            .map((item) => ({ ...item, label: item.name }));

        if (!this.has(word) && !found.some(({ name }) => same(name, word))) {
            found.push({ name: word, label: `Tambah "${word}"`, note: 'tidak ada di stok', soon: false });
        }
        return found;
    },

    typed() {
        this.open = true;
        this.active = 0;
        if (this.word.includes(',')) this.add(...this.word.split(',')); // typed or pasted list
    },

    move(step) {
        if (!this.hits.length) return;
        this.open = true;
        this.active = (this.active + step + this.hits.length) % this.hits.length;
    },

    choose() {
        const hit = this.hits[this.active];
        if (hit) this.add(hit.name);
    },

    // ---------- Budget ----------
    get budgetText() {
        return this.budget ? this.budget.toLocaleString('id-ID') : '';
    },

    set budgetText(text) {
        this.budget = Number(text.replace(/\D/g, '').slice(0, 7));
        this.problem = '';
    },

    // ---------- Photo ----------
    async showPhoto(input) {
        let [file] = input.files;
        if (!file) return;
        try {
            const smaller = await compress(file, 1600, 0.85);
            if (smaller.size < file.size) {
                const files = new DataTransfer();
                files.items.add(smaller);
                input.files = files.files;
                file = smaller;
            }
        } catch {
            // The browser cannot read this file: send it as it is, the server checks it
        }
        this.dropPhoto(false);
        this.preview = URL.createObjectURL(file);
    },

    dropPhoto(clear = true) {
        if (this.preview) URL.revokeObjectURL(this.preview);
        this.preview = null;
        if (clear) this.$refs.photo.value = '';
    },

    // ---------- Submit ----------
    submit(event) {
        this.problem = this.check();
        if (this.problem) {
            event.preventDefault();
            (this.mode === 'FCAI' ? this.$refs.word : this.$refs.budget).focus();
            return;
        }
        this.$refs.card.style.minHeight = `${this.$refs.card.offsetHeight}px`; // keep the page from jumping
        this.busy = true;
        this.$nextTick(() => {
            // On phones the card is higher than the screen, and the pot is in the middle of it
            this.$refs.cooking.scrollIntoView({ behavior: 'smooth', block: phone.matches ? 'center' : 'nearest' });
            cookHere(this.$refs.cooking, this.foods);
        });
    },

    // What jumps into the pot: the ingredients from their place on the shelf, the photo, or something for a small budget
    get foods() {
        if (this.mode === 'FBPB') return [{ photo: this.preview }];
        if (this.mode === 'FCBB') return ['telur', 'sawi', 'tahu', 'tomat'].map((art) => ({ art }));
        return this.picked.map((name) => ({
            art: Object.keys(words).find((art) => new RegExp(`\\b(?:${words[art]})\\b`, 'i').test(name)) ?? 'wadah',
            from: [...this.$root.querySelectorAll('.stock-item')].find((item) => same(item.dataset.name, name))?.querySelector('.stock-art'),
        }));
    },

    check() {
        if (this.mode === 'FCAI') {
            this.add(this.word); // a word that was typed but not confirmed still counts
            const text = this.picked.join(', ');
            if (!text) return 'Pilih atau ketik satu bahan dulu.';
            this.$refs.ingredients.value = text;
            if (text.length > 500) return 'Bahannya terlalu banyak. Hapus beberapa dulu.';
        }
        if (this.mode === 'FCBB' && (this.budget < 5000 || this.budget > 1000000)) {
            return 'Isi antara Rp 5.000 dan Rp 1.000.000.';
        }
        return '';
    },

    get waiting() {
        return {
            FCAI: 'Mencari resep yang memakai semua bahanmu',
            FCBB: 'Menghitung harga tiap bahan',
            FBPB: 'Mengenali makanan di fotomu',
        }[this.mode];
    },
});
