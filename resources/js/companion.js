/**
 * Companions live on the page: they wave hello when it opens, react when tapped, and every few
 * seconds one of them on screen does an activity of its own. Each character has shared moves and
 * a few of its own (Miu pounces, Robo glitches, Dino chomps, Oli flaps). The movements themselves
 * are CSS (`.cmp[data-react]`); this file only picks one, never the same twice in a row.
 */
const DURATION_MS = {
    jump: 950,
    spin: 950,
    wiggle: 950,
    wave: 950,
    happy: 1250,
    love: 1450,
    dance: 1850,
    stretch: 1450,
    shy: 1650,
    sleepy: 3250,
    pounce: 1350,
    glitch: 1150,
    scan: 1650,
    chomp: 1550,
    roar: 1350,
    flap: 1550,
    wink: 1250,
};

const OWN_MOVES = {
    miu: ['pounce', 'stretch'],
    robo: ['glitch', 'scan'],
    dino: ['chomp', 'roar'],
    oli: ['flap', 'wink'],
};

const TAP_MOVES = ['jump', 'spin', 'wiggle', 'wave', 'happy', 'love'];
const IDLE_MOVES = ['dance', 'stretch', 'shy', 'sleepy'];

const IDLE_MIN_MS = 5000;
const IDLE_MAX_MS = 9000;

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const character = (companion) => Object.keys(OWN_MOVES).find((name) => companion.classList.contains(`cmp-${name}`));

const pick = (companion, moves) => {
    const choices = moves.filter((name) => name !== companion.dataset.lastReact);

    return choices[Math.floor(Math.random() * choices.length)];
};

const react = (companion, reaction) => {
    if (companion.dataset.react) {
        return;
    }

    const chosen = reaction ?? pick(companion, [...TAP_MOVES, ...(OWN_MOVES[character(companion)] ?? [])]);

    companion.dataset.react = chosen;
    companion.dataset.lastReact = chosen;
    setTimeout(() => delete companion.dataset.react, DURATION_MS[chosen] ?? 950);
};

document.addEventListener('click', (event) => {
    const companion = event.target.closest?.('svg.cmp');

    if (companion) {
        react(companion);
    }
});

const greet = () => {
    if (reducedMotion()) {
        return;
    }

    document.querySelectorAll('svg.cmp').forEach((companion, index) => {
        setTimeout(() => react(companion, 'wave'), 500 + index * 250);
    });
};

/*
 * On screen, not busy, and not on a call: the call screen drives the companion through
 * data-state, and an activity must never cover listening or speaking.
 */
const free = (companion) => {
    if (companion.dataset.react || companion.closest('[data-state]:not([data-state="idle"])')) {
        return false;
    }

    const box = companion.getBoundingClientRect();

    return box.width > 0 && box.bottom > 0 && box.top < window.innerHeight;
};

const idle = () => {
    if (!document.hidden && !reducedMotion()) {
        const candidates = [...document.querySelectorAll('svg.cmp')].filter(free);
        const companion = candidates[Math.floor(Math.random() * candidates.length)];

        if (companion) {
            react(companion, pick(companion, [...IDLE_MOVES, ...(OWN_MOVES[character(companion)] ?? [])]));
        }
    }

    setTimeout(idle, IDLE_MIN_MS + Math.random() * (IDLE_MAX_MS - IDLE_MIN_MS));
};

document.addEventListener('DOMContentLoaded', () => {
    greet();
    setTimeout(idle, IDLE_MIN_MS);
});
document.addEventListener('livewire:navigated', greet);
