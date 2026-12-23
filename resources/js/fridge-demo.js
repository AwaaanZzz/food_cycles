// Landing page demo: tap ingredients on the shelf, see a sample recipe.
// Everything runs in the browser, so guests never spend Gemini quota.

export const foods = {
    nasi: 'Nasi',
    telur: 'Telur',
    tomat: 'Tomat',
    tempe: 'Tempe',
    tahu: 'Tahu',
    sawi: 'Sawi',
    cabai: 'Cabai',
    wortel: 'Wortel',
};

// [ingredients, name, minutes, price for 2 portions (thousand rupiah), first step]
const recipes = [
    [['nasi', 'telur', 'cabai'], 'Nasi goreng telur pedas', 15, 9, 'Ulek cabai dan bawang, tumis sampai harum, baru masukkan telur.'],
    [['nasi', 'wortel', 'sawi'], 'Nasi goreng sayur', 15, 8, 'Tumis wortel lebih dulu, lalu sawi, terakhir nasi.'],
    [['telur', 'tomat', 'cabai'], 'Telur balado', 25, 11, 'Rebus telur, kupas, lalu goreng sampai kulitnya berkerut.'],
    [['tahu', 'tempe', 'cabai'], 'Sambal goreng tahu tempe', 25, 10, 'Potong dadu tahu dan tempe, goreng terpisah sampai kuning.'],
    [['sawi', 'wortel', 'telur'], 'Capcay rumahan', 20, 10, 'Iris wortel tipis supaya matang bersamaan dengan sawi.'],
    [['tahu', 'wortel', 'telur'], 'Perkedel tahu wortel', 25, 9, 'Haluskan tahu, peras airnya, lalu campur wortel parut dan telur.'],
    [['tempe', 'tomat', 'cabai'], 'Tempe penyet sambal tomat', 20, 8, 'Goreng tempe, lalu ulek cabai, tomat, dan garam.'],
    [['telur', 'tomat'], 'Orak-arik telur tomat', 10, 7, 'Tumis tomat sampai layu, baru tuang telur kocok.'],
    [['tempe', 'cabai'], 'Oseng tempe cabai', 15, 6, 'Iris tempe tipis, goreng setengah kering, lalu tiriskan.'],
    [['tahu', 'sawi'], 'Tumis sawi tahu', 12, 7, 'Goreng tahu sampai berkulit, sisihkan, lalu tumis bawang.'],
    [['nasi', 'telur'], 'Nasi telur ceplok kecap', 10, 7, 'Goreng telur dengan api besar sampai pinggirnya garing.'],
    [['tahu', 'tomat'], 'Tahu kuah tomat', 15, 7, 'Tumis tomat sampai lumat, tambah air, lalu masukkan tahu.'],
    [['wortel', 'sawi'], 'Sup sawi wortel', 15, 6, 'Rebus wortel lima menit lebih dulu sebelum sawi.'],
    [['nasi'], 'Nasi goreng kampung', 10, 5, 'Tumis bawang sampai harum, lalu masukkan nasi dingin.'],
    [['telur'], 'Telur dadar', 10, 5, 'Kocok telur sampai berbusa supaya dadarnya tebal.'],
    [['tomat'], 'Sambal tomat', 10, 3, 'Goreng tomat sebentar sebelum diulek.'],
    [['tempe'], 'Tempe goreng bawang', 15, 5, 'Rendam tempe di air bawang dan garam 10 menit.'],
    [['tahu'], 'Tahu kecap', 15, 6, 'Goreng tahu sampai berkulit, lalu tiriskan.'],
    [['sawi'], 'Tumis sawi bawang', 8, 4, 'Cincang bawang putih, tumis dengan api besar.'],
    [['cabai'], 'Sambal bawang', 5, 3, 'Ulek cabai, bawang putih, dan garam, lalu siram minyak panas.'],
    [['wortel'], 'Sup wortel bening', 15, 4, 'Rebus air dengan bawang putih geprek sampai mendidih.'],
];

// ['nasi', 'telur', 'cabai'] -> "Nasi, telur, dan cabai"
function sentence(keys) {
    const words = keys.map((key, i) => (i === 0 ? foods[key] : foods[key].toLowerCase()));
    if (words.length < 3) return words.join(' dan ');
    return `${words.slice(0, -1).join(', ')}, dan ${words.at(-1)}`;
}

export default (initial = []) => ({
    picked: [...initial],

    has(key) {
        return this.picked.includes(key);
    },

    toggle(key) {
        this.picked = this.has(key) ? this.picked.filter((k) => k !== key) : [...this.picked, key];
    },

    // The recipe that uses the most of what was picked
    get recipe() {
        const best = recipes
            .filter(([needs]) => needs.every((key) => this.has(key)))
            .sort((a, b) => b[0].length - a[0].length)[0];
        if (!best) return null;

        const [needs, name, minutes, price, step] = best;
        const rest = Object.keys(foods).filter((key) => this.has(key) && !needs.includes(key));

        return {
            name,
            step,
            keys: needs,
            meta: `${minutes} menit, sekitar Rp\u00a0${price}.000 untuk 2\u00a0porsi`,
            left: rest.length ? `${sentence(rest)} masih bisa disimpan untuk besok.` : '',
        };
    },
});
