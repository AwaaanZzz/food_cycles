// Glass header: picks light or dark text from whatever scrolls behind it.
// Sections announce their backdrop with data-ground="dark" | "light" | "theme" | "busy"
// ("theme" = light in light mode, dark in dark mode; also used where nothing is announced.
// "busy" = the same over pictures and cards, see glass.css).

// Only Chromium can bend the backdrop with an SVG filter; other browsers get plain frosted glass
export const bendsGlass = () => !!navigator.userAgentData?.brands.some(({ brand }) => brand === 'Chromium');

export default (maps, tone = 'dark') => ({
    tone,
    lens: false,
    menu: false,
    frame: 0,

    init() {
        this.lens = bendsGlass();

        this.queue = () => {
            this.frame ||= requestAnimationFrame(() => {
                this.frame = 0;
                this.measure();
            });
        };
        window.addEventListener('scroll', this.queue, { passive: true });
        window.addEventListener('resize', this.queue);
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
        let ground = 'theme';
        let smallest = Infinity;
        document.querySelectorAll('[data-ground]').forEach((el) => {
            const box = el.getBoundingClientRect();
            const area = box.width * box.height;
            if (x >= box.left && x <= box.right && y >= box.top && y <= box.bottom && area < smallest) {
                smallest = area;
                ground = el.dataset.ground;
            }
        });
        this.tone = ground;
    },
});
