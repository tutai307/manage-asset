/**
 * Flashcard study screen (Alpine component): flip cards, quick quiz, matching race and grammar
 * cards. The server sends the unit's cards once; everything else happens in the page. A student's
 * record is saved through the Livewire component in the background; a teacher's preview saves
 * nothing.
 */

const QUIZ_LENGTH = 10;
const MATCH_PAIRS = 6;
const MATCH_PENALTY_MS = 1000;
const GRAMMAR_ROUND = 5;
const EXAMPLES_SHOWN = 3;
const SWIPE_PX = 90;
const DRAG_START_PX = 12;
const MIXED = -1;

const shuffle = (items) => {
    const a = [...items];
    for (let i = a.length - 1; i > 0; i--) {
        const j = Math.floor(Math.random() * (i + 1));
        [a[i], a[j]] = [a[j], a[i]];
    }
    return a;
};

const range = (n) => Array.from({ length: n }, (_, i) => i);

const escapeHtml = (text) =>
    String(text ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[c]);

let audio = null;
let soundOn = true;

const tone = (freqs, step, type = 'sine') => {
    if (!soundOn || typeof AudioContext === 'undefined') {
        return;
    }
    audio ??= new AudioContext();
    const start = audio.currentTime;
    freqs.forEach((freq, i) => {
        const osc = audio.createOscillator();
        const gain = audio.createGain();
        const t = start + i * step;
        osc.type = type;
        osc.frequency.value = freq;
        gain.gain.setValueAtTime(0.0001, t);
        gain.gain.exponentialRampToValueAtTime(0.15, t + 0.015);
        gain.gain.exponentialRampToValueAtTime(0.0001, t + step + 0.08);
        osc.connect(gain).connect(audio.destination);
        osc.start(t);
        osc.stop(t + step + 0.1);
    });
};

const sfx = {
    correct: () => tone([660, 990], 0.09),
    wrong: () => tone([240, 170], 0.12, 'triangle'),
    flip: () => tone([520], 0.04),
    win: () => tone([523, 659, 784, 1047], 0.11),
};

const speak = (text) => window.speakEnglish?.(text);

export const starsFor = (correct, total) => {
    const r = total ? correct / total : 0;
    return r >= 0.9 ? 3 : r >= 0.7 ? 2 : r >= 0.5 ? 1 : 0;
};

export const formatMs = (ms) => `${(ms / 1000).toFixed(1)}s`;

window.flashcardStudy = ({ vocab, grammar, progress, canSave, labels }) => ({
    vocab,
    grammar,
    labels,
    canSave,
    mode: 'flip',
    known: [...progress.known],
    quizStars: progress.quizStars,
    bestMatchMs: progress.bestMatchMs,
    sound: true,
    celebrate: false,
    pendingKnown: null,
    saveTimer: null,

    flip: { queue: [], pos: 0, flipped: false, frontVi: false, round: { known: 0, again: 0 }, drag: 0, dragging: false, startX: 0, swiped: false },
    quiz: { questions: null, i: 0, picked: null, correct: 0, combo: 0, maxCombo: 0, wrong: [] },
    match: { tiles: null, selected: null, matched: [], wrong: [], startedAt: 0, penalty: 0, now: 0, result: null, ticker: null },
    gram: { index: 0, allExamples: false, round: null, pos: 0, picked: null, correct: 0, wrong: [], seen: [] },

    init() {
        this.flipRestart(range(this.vocab.length));
        // Every word of the deck is fetched in the background, so each speaker tap plays at once.
        window.prefetchSpeech?.(this.vocab.map((v) => v.word));
        this.onKey = (e) => this.flipKey(e);
        window.addEventListener('keydown', this.onKey);
    },

    destroy() {
        window.removeEventListener('keydown', this.onKey);
        clearInterval(this.match.ticker);
        this.flushKnown();
    },

    // --- Shared ------------------------------------------------------------------------------

    t(key, params = {}) {
        let text = this.labels[key] ?? key;
        Object.keys(params)
            .sort((a, b) => b.length - a.length)
            .forEach((name) => (text = text.replaceAll(`:${name}`, params[name])));
        return text;
    },

    hl(text) {
        return escapeHtml(text).replace(/\*\*(.+?)\*\*/g, '<mark class="rounded bg-warn-soft px-0.5 font-semibold text-ink">$1</mark>');
    },

    plain(text) {
        return String(text ?? '').replace(/\*\*/g, '');
    },

    speak(text) {
        speak(this.plain(text));
    },

    formatMs,

    get pct() {
        return this.vocab.length ? Math.round((this.known.length / this.vocab.length) * 100) : 0;
    },

    get modes() {
        return ['flip', 'quiz', 'match', ...(this.grammar.length ? ['grammar'] : [])];
    },

    setMode(mode) {
        sfx.flip();
        window.stopSpeaking?.();
        this.mode = mode;
    },

    toggleSound() {
        this.sound = !this.sound;
        soundOn = this.sound;
    },

    party() {
        sfx.win();
        this.celebrate = true;
        setTimeout(() => (this.celebrate = false), 1600);
    },

    save(patch) {
        if (this.canSave) {
            this.$wire.saveProgress(patch);
        }
    },

    isKnown(word) {
        return this.known.includes(word);
    },

    markKnown(word, isKnown) {
        this.known = isKnown ? [...new Set([...this.known, word])] : this.known.filter((w) => w !== word);
        this.pendingKnown = [...this.known];
        clearTimeout(this.saveTimer);
        // Marks come quickly one after another, so they are sent together.
        this.saveTimer = setTimeout(() => this.flushKnown(), 1000);
    },

    flushKnown() {
        clearTimeout(this.saveTimer);
        if (this.pendingKnown) {
            this.save({ known: this.pendingKnown });
            this.pendingKnown = null;
        }
    },

    // --- Flip cards --------------------------------------------------------------------------

    get card() {
        return this.flip.pos < this.flip.queue.length ? this.vocab[this.flip.queue[this.flip.pos]] : null;
    },

    get unknownIndices() {
        return range(this.vocab.length).filter((i) => !this.isKnown(this.vocab[i].word));
    },

    flipRestart(indices) {
        Object.assign(this.flip, { queue: indices, pos: 0, flipped: false, round: { known: 0, again: 0 }, drag: 0 });
    },

    flipShuffle() {
        this.flipRestart(shuffle(this.flip.queue.slice(this.flip.pos)));
    },

    toggleFront() {
        this.flip.frontVi = !this.flip.frontVi;
        this.flip.flipped = false;
    },

    turnCard() {
        if (!this.card) {
            return;
        }
        sfx.flip();
        this.flip.flipped = !this.flip.flipped;
        // Read the word aloud when the English side comes up.
        if (this.flip.flipped === this.flip.frontVi) {
            speak(this.card.word);
        }
    },

    decide(isKnown) {
        const card = this.card;
        if (!card) {
            return;
        }
        this.markKnown(card.word, isKnown);
        if (isKnown) {
            sfx.correct();
            this.flip.round.known++;
        } else {
            this.flip.round.again++;
            // A card not yet known goes to the back of the line, to be seen again this round.
            this.flip.queue.push(this.flip.queue[this.flip.pos]);
        }
        this.flip.flipped = false;
        this.flip.drag = 0;
        this.flip.pos++;
        if (this.flip.pos >= this.flip.queue.length) {
            this.party();
            this.flushKnown();
        }
    },

    flipKey(e) {
        if (this.mode !== 'flip' || (e.target instanceof HTMLElement && e.target.closest('input, textarea, select, button'))) {
            return;
        }
        if (e.code === 'Space') {
            e.preventDefault();
            this.turnCard();
        } else if (e.key === 'ArrowRight') {
            this.decide(true);
        } else if (e.key === 'ArrowLeft') {
            this.decide(false);
        }
    },

    // A tap flips the card; only a sideways drag past DRAG_START_PX counts as a swipe.
    cardDown(e) {
        Object.assign(this.flip, { startX: e.clientX, swiped: false, dragging: true });
    },

    cardMove(e) {
        if (!this.flip.dragging) {
            return;
        }
        const d = e.clientX - this.flip.startX;
        if (!this.flip.swiped && Math.abs(d) > DRAG_START_PX) {
            this.flip.swiped = true;
            e.currentTarget.setPointerCapture?.(e.pointerId);
        }
        if (this.flip.swiped) {
            this.flip.drag = d;
        }
    },

    cardUp() {
        if (!this.flip.dragging) {
            return;
        }
        this.flip.dragging = false;
        if (Math.abs(this.flip.drag) > SWIPE_PX) {
            this.decide(this.flip.drag > 0);
        } else {
            this.flip.drag = 0;
        }
    },

    cardClick() {
        if (this.flip.swiped) {
            this.flip.swiped = false;
        } else {
            this.turnCard();
        }
    },

    get tilt() {
        return Math.max(-1, Math.min(1, this.flip.drag / SWIPE_PX));
    },

    // --- Quick quiz --------------------------------------------------------------------------

    get quizLength() {
        return Math.min(QUIZ_LENGTH, this.vocab.length);
    },

    get question() {
        return this.quiz.questions?.[this.quiz.i] ?? null;
    },

    quizStart() {
        const kinds = ['meaning', 'word', 'listen'];
        const questions = shuffle(this.vocab)
            .slice(0, QUIZ_LENGTH)
            .map((target, i) => ({
                kind: kinds[i % kinds.length],
                target,
                options: shuffle([target, ...shuffle(this.vocab.filter((v) => v.word !== target.word)).slice(0, 3)]),
            }));
        Object.assign(this.quiz, { questions, i: 0, picked: null, correct: 0, combo: 0, maxCombo: 0, wrong: [] });
        if (questions[0]?.kind === 'listen') {
            speak(questions[0].target.word);
        }
    },

    quizLabel(option) {
        return this.question.kind === 'word' ? option.meaning : option.word;
    },

    quizChoose(option) {
        const q = this.question;
        if (!q || this.quiz.picked !== null) {
            return;
        }
        this.quiz.picked = option.word;
        if (option.word === q.target.word) {
            sfx.correct();
            this.quiz.correct++;
            this.quiz.combo++;
            this.quiz.maxCombo = Math.max(this.quiz.maxCombo, this.quiz.combo);
        } else {
            sfx.wrong();
            this.quiz.combo = 0;
            this.quiz.wrong.push(q.target);
        }
        if (q.kind !== 'listen') {
            speak(q.target.word);
        }
    },

    quizOptionClass(option) {
        const q = this.question;
        if (this.quiz.picked === null) {
            return 'border-line bg-surface hover:-translate-y-0.5 hover:border-brand-200 hover:bg-brand-50';
        }
        if (option.word === q.target.word) {
            return 'border-good bg-good-soft text-good';
        }
        return option.word === this.quiz.picked ? 'fc-shake border-bad bg-bad-soft text-bad' : 'border-line bg-surface opacity-50';
    },

    quizNext() {
        this.quiz.i++;
        this.quiz.picked = null;
        const next = this.question;
        if (next?.kind === 'listen') {
            speak(next.target.word);
        }
        if (!next) {
            const stars = this.quizResultStars;
            if (stars >= 2) {
                this.party();
            }
            if (stars > this.quizStars) {
                this.quizStars = stars;
                this.save({ quizStars: stars });
            }
        }
    },

    get quizResultStars() {
        return starsFor(this.quiz.correct, this.quiz.questions?.length ?? 0);
    },

    // --- Matching race -----------------------------------------------------------------------

    get matchPairs() {
        return Math.min(MATCH_PAIRS, this.vocab.length);
    },

    matchStart(at) {
        const picked = shuffle(this.vocab).slice(0, MATCH_PAIRS);
        const tiles = shuffle(
            picked.flatMap((v, pair) => [
                { id: `en-${pair}`, pair, side: 'en', text: v.word, emoji: '' },
                { id: `vi-${pair}`, pair, side: 'vi', text: v.meaning, emoji: v.emoji },
            ]),
        );
        Object.assign(this.match, { tiles, selected: null, matched: [], wrong: [], penalty: 0, result: null, startedAt: at, now: at });
        clearInterval(this.match.ticker);
        this.match.ticker = setInterval(() => (this.match.now = performance.now()), 100);
    },

    get matchElapsed() {
        return Math.max(0, this.match.result?.ms ?? this.match.now - this.match.startedAt + this.match.penalty);
    },

    matchPick(tile, at) {
        const m = this.match;
        if (!m.tiles || m.matched.includes(tile.pair) || m.wrong.length) {
            return;
        }
        if (tile.side === 'en') {
            speak(tile.text);
        }
        if (!m.selected) {
            m.selected = tile.id;
            return;
        }
        if (m.selected === tile.id) {
            m.selected = null;
            return;
        }
        const first = m.tiles.find((t) => t.id === m.selected);
        if (first.side === tile.side) {
            m.selected = tile.id;
            return;
        }
        if (first.pair === tile.pair) {
            sfx.correct();
            m.matched.push(tile.pair);
            m.selected = null;
            if (m.matched.length === m.tiles.length / 2) {
                clearInterval(m.ticker);
                const ms = Math.round(at - m.startedAt + m.penalty);
                m.result = { ms, record: this.bestMatchMs === null || ms < this.bestMatchMs, previous: this.bestMatchMs };
                this.party();
                if (m.result.record) {
                    this.bestMatchMs = ms;
                    this.save({ matchMs: ms });
                }
            }
        } else {
            sfx.wrong();
            m.penalty += MATCH_PENALTY_MS;
            m.wrong = [first.id, tile.id];
            m.selected = null;
            setTimeout(() => (m.wrong = []), 450);
        }
    },

    matchTileClass(tile) {
        const m = this.match;
        if (m.matched.includes(tile.pair)) {
            return 'pointer-events-none scale-90 border-good bg-good-soft opacity-0';
        }
        if (m.wrong.includes(tile.id)) {
            return 'fc-shake border-bad bg-bad-soft';
        }
        if (m.selected === tile.id) {
            return 'border-brand-600 bg-brand-50 shadow-[0_var(--lift)_0_var(--color-brand-600)]';
        }
        return tile.side === 'en'
            ? 'border-line bg-surface hover:border-brand-200'
            : 'border-line bg-ground hover:border-brand-200';
    },

    // --- Grammar cards -----------------------------------------------------------------------

    get point() {
        return this.gram.index === MIXED ? null : this.grammar[this.gram.index];
    },

    get allQuiz() {
        return this.grammar.flatMap((g) => g.quiz.map((q) => ({ ...q, topic: g.title })));
    },

    get practiceItems() {
        return this.point ? this.point.quiz.map((q) => ({ ...q, topic: this.point.title })) : this.allQuiz;
    },

    get shownExamples() {
        const examples = this.point?.examples ?? [];
        return this.gram.allExamples ? examples : examples.slice(0, EXAMPLES_SHOWN);
    },

    get hiddenExamples() {
        return Math.max(0, (this.point?.examples.length ?? 0) - EXAMPLES_SHOWN);
    },

    get roundSize() {
        return Math.min(GRAMMAR_ROUND, this.practiceItems.length);
    },

    showPoint(index) {
        Object.assign(this.gram, { index, allExamples: false, round: null, pos: 0, picked: null, correct: 0, wrong: [], seen: [] });
    },

    // Questions answered wrongly last time come first, then new ones, then the rest.
    practiceStart() {
        const g = this.gram;
        const all = range(this.practiceItems.length);
        const queue = [
            ...shuffle(all.filter((i) => g.wrong.includes(i))),
            ...shuffle(all.filter((i) => !g.wrong.includes(i) && !g.seen.includes(i))),
            ...shuffle(all.filter((i) => !g.wrong.includes(i) && g.seen.includes(i))),
        ];
        g.round = queue.slice(0, GRAMMAR_ROUND).map((item) => ({ item, order: shuffle(range(this.practiceItems[item].options.length)) }));
        Object.assign(g, { pos: 0, picked: null, correct: 0 });
    },

    get asked() {
        const g = this.gram;
        return g.round && g.pos < g.round.length ? { ...g.round[g.pos], q: this.practiceItems[g.round[g.pos].item] } : null;
    },

    practicePick(option) {
        const g = this.gram;
        const asked = this.asked;
        if (!asked || g.picked !== null) {
            return;
        }
        const ok = option === asked.q.answer;
        g.picked = option;
        g.seen = [...new Set([...g.seen, asked.item])];
        g.wrong = ok ? g.wrong.filter((i) => i !== asked.item) : [...new Set([...g.wrong, asked.item])];
        if (ok) {
            sfx.correct();
            g.correct++;
        } else {
            sfx.wrong();
        }
    },

    practiceOptionClass(option) {
        const g = this.gram;
        if (g.picked === null) {
            return 'border-line bg-surface hover:border-brand-200 hover:bg-brand-50';
        }
        if (option === this.asked.q.answer) {
            return 'border-good bg-good-soft text-good';
        }
        return option === g.picked ? 'fc-shake border-bad bg-bad-soft text-bad' : 'border-line opacity-50';
    },

    practiceNext() {
        const g = this.gram;
        g.pos++;
        g.picked = null;
        if (g.pos >= g.round.length && g.correct === g.round.length) {
            this.party();
        }
    },

    get practiceDone() {
        return this.gram.round !== null && this.gram.pos >= this.gram.round.length;
    },
});
