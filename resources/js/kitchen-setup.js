// Preferences: which tools are in the kitchen and what the cook wants to watch.

const phrase = (names) => (names.length < 3 ? names.join(' dan ') : `${names.slice(0, -1).join(', ')}, dan ${names.at(-1)}`);

/** says: per tool the word for it in a sentence */
export default ({ tools, diets, says }) => ({
    tools: [...tools],
    diets: [...diets],

    show(open) {
        if (open && !this.$root.open) this.$root.showModal();
        if (!open && this.$root.open) this.$root.close();
    },

    // Closed without saving: next time everything is as it was
    closed() {
        this.$store.app.showPrefsModal = false;
        this.tools = [...tools];
        this.diets = [...diets];
    },

    get says() {
        const wishes = this.diets.length ? phrase(this.diets.map((diet) => diet.toLowerCase())) : 'boleh apa saja';
        const words = Object.keys(says).filter((name) => this.tools.includes(name)).map((name) => says[name]);
        const known = words.length > 4 ? [...words.slice(0, 3), `${words.length - 3} alat lain`] : words;
        return `Resepmu nanti ${wishes}, ${known.length ? `dimasak dengan ${phrase(known)}` : 'dengan alat dapur umum'}.`;
    },
});
