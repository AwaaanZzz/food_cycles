// The guide: a book whose leaves turn on wide screens, and cards that slide on phones.

export default (count) => ({
    page: -1, // -1 = closed

    get cards() {
        return getComputedStyle(this.$refs.pages).display === 'grid';
    },

    show(open) {
        if (open && !this.$root.open) {
            this.$root.showModal();
            // The book opens by itself, so nobody has to find out that the cover is a button
            if (this.cards) this.page = 0;
            else setTimeout(() => this.$root.open && this.page < 0 && (this.page = 0), 650);
        }
        if (!open && this.$root.open) this.$root.close();
    },

    closed() {
        this.$store.app.openDemo = false;
        this.page = -1;
        this.$refs.pages.scrollLeft = 0;
    },

    go(page) {
        if (page < 0 || page >= count) return;
        this.page = page;
        if (this.cards) this.$refs.pages.scrollTo({ left: page * this.$refs.pages.clientWidth, behavior: 'smooth' });
    },

    // Phones: the card that was swiped to
    look() {
        if (this.cards) this.page = Math.round(this.$refs.pages.scrollLeft / this.$refs.pages.clientWidth);
    },
});
