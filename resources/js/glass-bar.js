// Glass header on guest pages: picks light or dark text from whatever scrolls behind it.
// Sections announce their backdrop with data-ground="dark" | "light" | "theme"
// ("theme" = light in light mode, dark in dark mode).

export default (maps) => ({
    tone: 'dark',
    lens: false,
    frame: 0,

    init() {
        // Only Chromium can bend the backdrop with an SVG filter; other browsers get plain frosted glass
        this.lens = !!navigator.userAgentData?.brands.some(({ brand }) => brand === 'Chromium');

        this.queue = () => {
            this.frame ||= requestAnimationFrame(() => {
                this.frame = 0;
                this.measure();
            });
        };
        window.addEventListener('scroll', this.queue, { passive: true });
        window.addEventListener('resize', this.queue);
        this.$watch('$store.app.isDark', () => this.queue());
        this.measure();
    },

    destroy() {
        window.removeEventListener('scroll', this.queue);
        window.removeEventListener('resize', this.queue);
        cancelAnimationFrame(this.frame);
    },

    measure() {
        const { offsetWidth: width, offsetHeight: height } = this.$refs.bar;
        const map = this.$refs.map;
        map.setAttribute('width', width);
        map.setAttribute('height', height);
        map.setAttribute('href', width < 640 ? maps.narrow : maps.wide);

        const spot = this.$refs.probe.getBoundingClientRect();
        const x = spot.left + spot.width / 2;
        const y = spot.top + spot.height / 2;

        // The smallest section under the button wins (a white card on a blue page counts as white)
        let ground = 'dark';
        let smallest = Infinity;
        document.querySelectorAll('[data-ground]').forEach((el) => {
            const box = el.getBoundingClientRect();
            const area = box.width * box.height;
            if (x >= box.left && x <= box.right && y >= box.top && y <= box.bottom && area < smallest) {
                smallest = area;
                ground = el.dataset.ground;
            }
        });
        this.tone = ground === 'theme' ? (this.$store.app.isDark ? 'dark' : 'light') : ground;
    },
});
