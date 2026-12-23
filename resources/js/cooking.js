// While the AI is working: the ingredients jump into the pot and are tossed around until the page changes,
// and nothing else on the page can be clicked, so a request is never sent twice.
// Markup: components/cook-stage (the pot), cook-busy (pot and text), cook-dialog (the same as a window). Styles: cooking.css

const STAY = 4; // this many keep showing above the rim, the others go under
const LATE = 20000; // when to say that it takes longer than usual
const calm = window.matchMedia('(prefers-reduced-motion: reduce)');

let locked = [];
let timers = [];
let stage = null;

const wait = (ms) => new Promise((resolve) => timers.push(setTimeout(resolve, ms)));

function lock(open) {
    for (let node = open; node && node !== document.body; node = node.parentElement) {
        for (const other of node.parentElement.children) {
            if (other === node || other.inert || ['SCRIPT', 'STYLE', 'TEMPLATE'].includes(other.tagName)) continue;
            other.inert = true;
            other.classList.add('is-waiting');
            locked.push(other);
        }
    }
    document.documentElement.dataset.cooking = '';
}

const onScreen = (box) => box.width > 0 && box.bottom > 0 && box.top < window.innerHeight && box.right > 0 && box.left < window.innerWidth;

/** One ingredient: from its shelf, or from beside the pot, to above the pot and then in. */
async function jump({ picture, from }, i, place, count) {
    await wait(120 + i * 230);
    const air = stage.querySelector('.cook-air');
    const pan = stage.querySelector('.cook-pan');
    const home = place.getBoundingClientRect();
    const sky = air.getBoundingClientRect();
    const start = from?.getBoundingClientRect();
    const seen = start && onScreen(start);
    const side = i % 2 ? 1 : -1;
    const top = stage.offsetHeight * 0.62;

    // Positions are those of the middle of the drawing, seen from the middle of its place in the pot
    const x = seen ? start.left + start.width / 2 - home.left - home.width / 2 : side * (sky.width / 2 + 40);
    const y = seen ? start.top + start.height / 2 - home.top - home.height / 2 : -10;
    const size = seen ? start.width / home.width : 0.9;

    const flyer = document.createElement('span');
    const inner = document.createElement('span');
    flyer.className = 'cook-flyer';
    flyer.style.cssText = `left:${home.left - sky.left}px;top:${home.top - sky.top}px;width:${home.width}px`;
    inner.append(picture.cloneNode(true));
    flyer.append(inner);
    air.append(flyer);
    if (seen) from.classList.add('is-gone');

    // Sideways at an even pace and upwards slowing down makes an arc
    const time = { duration: seen ? 640 : 560, fill: 'forwards' };
    flyer.animate([{ transform: `translateX(${x}px)` }, { transform: 'none' }], { ...time, easing: 'cubic-bezier(0.3, 0.1, 0.6, 1)' });
    await inner.animate(
        [
            { transform: `translateY(${y}px) scale(${size})`, opacity: seen ? 1 : 0 },
            { opacity: 1, offset: 0.2 },
            { transform: `translateY(${-top}px) rotate(${side * -200}deg)` },
        ],
        { ...time, easing: 'cubic-bezier(0.15, 0.75, 0.4, 1)' },
    ).finished;

    // From here it falls behind the rim, so the one inside the pot takes over
    flyer.remove();
    place.style.visibility = 'visible';
    await place.firstElementChild.animate(
        [{ transform: `translateY(${-top}px) rotate(${side * -200}deg)` }, { transform: i < STAY ? 'rotate(-360deg)' : 'translateY(60%) rotate(-360deg)' }],
        { duration: 260, easing: 'cubic-bezier(0.6, 0, 0.9, 0.6)' },
    ).finished;
    if (i >= STAY) place.remove();
    pan.animate([{ transform: 'translateY(4px) scale(1.05, 0.93)' }, { transform: 'scale(0.98, 1.03)', offset: 0.5 }, { transform: 'none' }], { duration: 260 });
}

/**
 * foods: [{ art, from }] or [{ photo }]; art = name of a drawing (components/food), from = where it stands now, if it is on this page
 */
async function play(foods) {
    const drawings = stage.querySelector('template').content;
    const pot = stage.querySelector('.cook-foods');
    const list = foods
        .map(({ art, photo, from }) => {
            let picture = drawings.querySelector(`[data-art="${art}"]`)?.firstElementChild;
            if (photo) {
                picture = document.createElement('img');
                picture.src = photo;
                picture.alt = '';
            }
            return { picture, from };
        })
        .filter(({ picture }) => picture)
        .slice(0, 8);

    const count = Math.min(list.length, STAY);
    pot.replaceChildren();
    delete stage.dataset.tossing;
    // As many throws per round as there are ingredients, and the pot moves with every one that lands
    const beat = count > 2 ? 0.72 : count > 1 ? 0.85 : 1.5;
    stage.style.setProperty('--beat', `${beat}s`);
    stage.style.setProperty('--round', `${beat * count}s`);
    stage.style.setProperty('--offset', `${count % 2 ? beat / 2 : 0}s`);

    const places = list.map(({ picture }, i) => {
        const place = document.createElement('span');
        const inner = document.createElement('span');
        place.className = 'cook-food';
        place.style.setProperty('--shift', i < STAY ? i - (count - 1) / 2 : 0);
        place.style.setProperty('--turn', i);
        if (!calm.matches) place.style.visibility = 'hidden';
        inner.append(picture.cloneNode(true));
        place.append(inner);
        pot.append(place);
        return place;
    });
    if (calm.matches) return places.slice(STAY).forEach((place) => place.remove());

    const playing = stage;
    await Promise.all(list.map((food, i) => jump(food, i, places[i], count)));
    playing.dataset.tossing = '';
}

function begin(box, foods) {
    stage = box.querySelector('.cook-stage');
    box.focus({ preventScroll: true });
    const note = box.querySelector('.cook-note');
    timers.push(setTimeout(() => (note.textContent = note.dataset.late), LATE));
    play(foods).catch(() => {}); // the drawing may never get in the way of the recipe
}

/** box: the .cook-busy on this page, already visible */
export function cookHere(box, foods) {
    lock(box);
    begin(box, foods);
}

/** For pages without a card of their own */
export function cookInWindow(foods) {
    const dialog = document.querySelector('.cook-dialog');
    dialog.addEventListener('cancel', (event) => event.preventDefault());
    dialog.addEventListener('keydown', (event) => event.key === 'Escape' && event.preventDefault());
    dialog.showModal();
    document.documentElement.dataset.cooking = '';
    begin(dialog.querySelector('.cook-busy'), foods);
}

/** Back on the page with the browser's back button */
export function stopCooking() {
    timers.forEach(clearTimeout);
    timers = [];
    locked.forEach((element) => {
        element.inert = false;
        element.classList.remove('is-waiting');
    });
    locked = [];
    document.querySelectorAll('.is-gone').forEach((element) => element.classList.remove('is-gone'));
    document.querySelector('.cook-dialog')?.close();
    stage?.querySelector('.cook-air').replaceChildren();
    delete document.documentElement.dataset.cooking;
}
window.addEventListener('pageshow', (event) => event.persisted && stopCooking());
