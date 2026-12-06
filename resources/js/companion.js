/**
 * Companions react when tapped: a jump, a spin, a wiggle or a wave, never the same twice in a row.
 * They also wave hello when a page opens. The movements themselves are CSS (`.cmp[data-react]`).
 */
const REACTIONS = ['jump', 'spin', 'wiggle', 'wave'];
const REACTION_MS = 950;

const react = (companion, reaction) => {
    if (companion.dataset.react) {
        return;
    }

    const choices = REACTIONS.filter((name) => name !== companion.dataset.lastReact);
    const chosen = reaction ?? choices[Math.floor(Math.random() * choices.length)];

    companion.dataset.react = chosen;
    companion.dataset.lastReact = chosen;
    setTimeout(() => delete companion.dataset.react, REACTION_MS);
};

document.addEventListener('click', (event) => {
    const companion = event.target.closest?.('svg.cmp');

    if (companion) {
        react(companion);
    }
});

const greet = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    document.querySelectorAll('svg.cmp').forEach((companion, index) => {
        setTimeout(() => react(companion, 'wave'), 500 + index * 250);
    });
};

document.addEventListener('DOMContentLoaded', greet);
document.addEventListener('livewire:navigated', greet);
