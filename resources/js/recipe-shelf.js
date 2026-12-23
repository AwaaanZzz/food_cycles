import { bendsGlass } from './glass-bar';

// Riwayat and Tersimpan: searching or filtering changes the shelves without a reload.
// Without this script the form and links still work.
export default () => ({
    lens: false,
    busy: false,
    found: '',
    request: null,

    init() {
        this.maps = this.$root.querySelectorAll('[data-fits]'); // $root is gone for a filter link that has just been replaced
        this.lens = bendsGlass();
        this.fit = () => this.fitMaps();
        window.addEventListener('resize', this.fit);
        this.fit();
    },

    destroy() {
        window.removeEventListener('resize', this.fit);
        this.request?.abort();
    },

    // The displacement maps have to be as wide as the capsules they belong to
    fitMaps() {
        this.maps.forEach((map) => map.setAttribute('width', document.getElementById(map.dataset.fits).offsetWidth));
    },

    search(words) {
        const url = new URL(location.href);
        url.searchParams.delete('page');
        words.trim() ? url.searchParams.set('q', words.trim()) : url.searchParams.delete('q');
        if (url.href !== location.href) this.load(url.href);
    },

    async filter(link) {
        await this.load(link.href);
        document.querySelector('#recipe-filters [aria-current]')?.focus({ preventScroll: true });
    },

    // Fetches the page and takes the filters and the shelves out of it
    async load(url) {
        this.request?.abort();
        const request = (this.request = new AbortController());
        this.busy = true;

        try {
            const response = await fetch(url, { signal: request.signal });
            const page = new DOMParser().parseFromString(await response.text(), 'text/html');
            const parts = ['recipe-filters', 'recipe-list'].map((id) => [document.getElementById(id), page.getElementById(id)]);
            if (!response.ok || parts.some(([, next]) => !next)) throw new Error('Unexpected page');

            parts.forEach(([now, next]) => now.replaceWith(next));
            history.replaceState(null, '', url);
            this.found = document.getElementById('recipe-list').dataset.found;
            this.fitMaps();
        } catch (error) {
            if (error.name !== 'AbortError') location.href = url;
        } finally {
            if (this.request === request) this.busy = false;
        }
    },
});

// Heart on a dish: saves the recipe or takes it out of Tersimpan. The dish stays on the shelf until the next visit, so a slip is easy to undo.
export const saveHeart = (url, saved) => ({
    saved,
    busy: false,

    async toggle() {
        if (this.busy) return;
        this.busy = true;
        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.content, Accept: 'application/json' },
            });
            if (!response.ok) throw new Error(response.status);
            this.saved = (await response.json()).is_saved;
        } catch {
            this.$root.submit();
        } finally {
            this.busy = false;
        }
    },
});
