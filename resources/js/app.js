import './bootstrap';
import './flashcards';
import './feedback';
import './companion';
import './daily';

/**
 * Read English aloud in the student's companion voice (AM-038, AM-039).
 *
 * Every clip is made on the server by Piper and cached there as a file; the browser keeps it too,
 * so a word plays instantly from the second time on, and most words were made before anyone
 * asked. The layout gives the voice (`data-speech-url`) and the student's level speed
 * (`data-speech-rate`); the speed changes the pace only, never the pitch.
 */
let request = 0;
let currentAudio = null;

const notify = (message, type) => {
    if (message) {
        window.dispatchEvent(new CustomEvent('notify', { detail: { message, type } }));
    }
};

/** The same cleanup the server does, so one sentence always maps to one cached clip. */
const spoken = (text) => String(text ?? '').replaceAll('**', '').replace(/\s+/g, ' ').trim();

const pageVoice = () => ({
    url: document.body.dataset.speechUrl,
    rate: Number(document.body.dataset.speechRate) || 1,
});

const clipUrl = (text, voice) => `${voice.url}&t=${encodeURIComponent(spoken(text))}`;

const clip = (text, voice) => {
    const audio = new Audio(clipUrl(text, voice));
    audio.preservesPitch = true;
    audio.defaultPlaybackRate = voice.rate;
    audio.playbackRate = voice.rate;
    return audio;
};

/** While a word is read aloud, every companion on the page talks along (see app.css). */
const voiceOn = (on) => {
    if (on) {
        document.body.dataset.voice = 'on';
    } else {
        delete document.body.dataset.voice;
    }
};

window.stopSpeaking = () => {
    request++;
    currentAudio?.pause();
    currentAudio = null;
    voiceOn(false);
};

/**
 * @param {string} text
 * @param {{url: string, rate: number}} [voice] another voice than the page's, e.g. to try one out
 */
window.speakEnglish = async (text, voice = pageVoice()) => {
    window.stopSpeaking();
    const id = request;

    if (!spoken(text) || !voice.url) {
        return;
    }

    currentAudio = clip(text, voice);
    currentAudio.addEventListener('playing', () => id === request && voiceOn(true));
    currentAudio.addEventListener('ended', () => id === request && voiceOn(false));
    currentAudio.addEventListener('error', () => voiceOn(false));

    try {
        await currentAudio.play();
    } catch (error) {
        if (id === request && error?.name !== 'AbortError') {
            notify(document.body.dataset.speechFailed, 'error');
        }
    }
};

/**
 * Ask for clips before they are needed, a few at a time, so the next tap plays at once.
 *
 * @param {string[]} texts
 */
window.prefetchSpeech = async (texts, voice = pageVoice()) => {
    if (!voice.url) {
        return;
    }

    const queue = [...new Set(texts.map(spoken).filter(Boolean))];
    const worker = async () => {
        while (queue.length) {
            try {
                await fetch(clipUrl(queue.shift(), voice), { credentials: 'same-origin', priority: 'low' });
            } catch {
                // Offline or refused: the clip is simply fetched when it is played.
            }
        }
    };

    await Promise.all([worker(), worker(), worker()]);
};

/**
 * The call screen measures the companion's loudness to move its mouth.
 */
let audioContext = null;

const unlockAudio = () => {
    try {
        audioContext ??= new AudioContext();
        audioContext.resume();
    } catch {
        audioContext = null;
    }
};

/**
 * Report the audio's loudness (0…1) every frame until it stops. Without a running AudioContext the
 * mouth still moves, on a steady rhythm instead of the real sound.
 */
const meter = (audio, onLevel) => {
    let analyser = null;

    if (audioContext?.state === 'running') {
        analyser = audioContext.createAnalyser();
        analyser.fftSize = 512;
        audioContext.createMediaElementSource(audio).connect(analyser).connect(audioContext.destination);
    }

    const samples = new Uint8Array(512);

    const frame = (time) => {
        if (audio.paused || audio.ended) {
            onLevel(0);
            return;
        }

        if (analyser) {
            analyser.getByteTimeDomainData(samples);
            let sum = 0;
            for (const sample of samples) {
                sum += ((sample - 128) / 128) ** 2;
            }
            onLevel(Math.min(1, Math.sqrt(sum / samples.length) * 5));
        } else {
            onLevel(0.5 + 0.5 * Math.sin(time / 70));
        }

        requestAnimationFrame(frame);
    };

    requestAnimationFrame(frame);
};

/**
 * @param {string} text
 * @param {{url: string, rate: number}} voice
 * @param {(level: number) => void} onLevel
 * @returns {Promise<boolean>} true when the line played to the end, false when it was stopped
 */
const speakAsCompanion = async (text, voice, onLevel) => {
    window.stopSpeaking();
    const audio = clip(text, voice);
    currentAudio = audio;

    const finished = new Promise((resolve, reject) => {
        audio.onended = () => resolve(true);
        audio.onpause = () => resolve(audio.ended);
        audio.onerror = reject;
    });

    audio.addEventListener('playing', () => meter(audio, onLevel), { once: true });
    await audio.play();

    return finished;
};

/**
 * Learners pause to think mid-sentence, so what they say is only sent after this much silence
 * following their last word — or straight away with the "I'm done" button.
 */
const SEND_AFTER_SILENCE_MS = 4000;

/** Browser recognition sessions that end with nothing heard before the call pauses itself. */
const MAX_SILENT_SESSIONS = 4;

/**
 * AM-025: the role-play as a hands-free video call.
 *
 * ready → (start) → speaking → listening → thinking → speaking … → ended.
 * The companion speaks; when it finishes the microphone opens; once the student has been silent
 * for SEND_AFTER_SILENCE_MS the sentence is sent through Livewire; the reply arrives as a
 * `companion-replied` event. Without speech recognition the student types instead and the
 * companion still speaks.
 *
 * @param {{notAllowed: string, noSpeech: string, failed: string, voiceFailed: string}} messages
 */
window.companionCall = (messages) => ({
    state: 'ready',
    subtitles: true,
    caption: '',
    // The Vietnamese meaning of the caption, for the levels that get it; kept apart from the English.
    captionVi: '',
    heard: '',
    error: '',
    typing: false,
    finishing: false,
    recognition: null,
    silentTries: 0,
    // What earlier recognition sessions heard; the browser ends a session on a long pause.
    committed: '',
    // 1 → 0 while the silence before sending runs out.
    sendCountdown: 0,
    sendTimer: null,

    init() {
        if (this.$root.dataset.finished === '1') {
            this.state = 'ended';
        }

        // The opening line is ready before the student presses Call.
        window.prefetchSpeech([this.$root.dataset.opening], this.voice);

        try {
            this.subtitles = localStorage.getItem('companion-subtitles') !== 'off';
        } catch {
            // Storage blocked: keep subtitles on.
        }

        const Recognition = window.SpeechRecognition || window.webkitSpeechRecognition;

        if (!Recognition) {
            this.typing = true;
            return;
        }

        this.recognition = new Recognition();
        this.recognition.lang = 'en-US';
        this.recognition.interimResults = true;
        this.recognition.continuous = true;

        this.recognition.onresult = (event) => {
            if (this.state !== 'listening') {
                return;
            }

            let transcript = '';
            for (let i = 0; i < event.results.length; i++) {
                transcript += event.results[i][0].transcript;
            }
            this.heard = `${this.committed} ${transcript}`.trim();

            if (this.heard) {
                this.armSendTimer();
            }
        };

        this.recognition.onerror = (event) => {
            if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                this.error = messages.notAllowed;
                this.typing = true;
                this.state = 'paused';
            } else if (event.error !== 'no-speech' && event.error !== 'aborted') {
                this.error = messages.failed;
            }
        };

        this.recognition.onend = () => {
            if (this.state !== 'listening') {
                return;
            }

            // The browser closed the session on a pause: keep what was said and listen on.
            // The send timer, not the end of a session, decides when the sentence is complete.
            this.committed = this.heard;

            if (!this.heard && ++this.silentTries >= MAX_SILENT_SESSIONS) {
                this.error = messages.noSpeech;
                this.state = 'paused';
                return;
            }

            this.openMicrophone();
        };

        // Stop the microphone when the student leaves the page.
        window.addEventListener('beforeunload', () => this.recognition?.abort());
    },

    get voice() {
        return JSON.parse(this.$root.dataset.voice);
    },

    get inCall() {
        return !['ready', 'ended'].includes(this.state);
    },

    start() {
        unlockAudio();
        this.error = '';
        this.say(this.$root.dataset.opening, this.$root.dataset.openingVi);
    },

    async say(text, translation = null) {
        this.stopMicrophone();
        this.caption = text;
        this.captionVi = translation || '';
        this.heard = '';
        // Until the first sound plays (a cached clip: a blink; a new sentence: about a second).
        this.state = 'loading';

        let completed = false;

        try {
            completed = await speakAsCompanion(text, this.voice, (level) => {
                if (this.state === 'loading') {
                    this.state = 'speaking';
                }
                this.$root.style.setProperty('--mouth', level.toFixed(2));
            });
        } catch {
            // The voice could not play: the line stays on screen as a subtitle.
            this.error = messages.voiceFailed;
            this.subtitles = true;
            completed = true;
        }

        if (!completed || !this.inCall) {
            return;
        }

        if (this.finishing) {
            this.state = 'ended';
            return;
        }

        this.listen();
    },

    listen() {
        this.state = 'listening';
        this.silentTries = 0;
        this.heard = '';
        this.committed = '';
        this.clearSendTimer();

        if (!this.typing) {
            this.openMicrophone();
        }
    },

    armSendTimer() {
        this.clearSendTimer();
        const sendAt = Date.now() + SEND_AFTER_SILENCE_MS;
        this.sendCountdown = 1;

        this.sendTimer = setInterval(() => {
            const left = sendAt - Date.now();
            this.sendCountdown = Math.max(0, left / SEND_AFTER_SILENCE_MS);

            if (left <= 0) {
                this.sendNow();
            }
        }, 100);
    },

    clearSendTimer() {
        clearInterval(this.sendTimer);
        this.sendTimer = null;
        this.sendCountdown = 0;
    },

    /** "I'm done": send what was heard without waiting for the silence. */
    sendNow() {
        this.clearSendTimer();

        if (this.state === 'listening' && this.heard) {
            this.submit(this.heard);
        }
    },

    /** "Say it again": forget what was heard; the microphone reopens when the session ends. */
    sayAgain() {
        this.clearSendTimer();
        this.heard = '';
        this.committed = '';
        this.silentTries = 0;
        this.stopMicrophone();
    },

    openMicrophone() {
        try {
            this.recognition?.start();
        } catch {
            // Already started.
        }
    },

    stopMicrophone() {
        this.clearSendTimer();

        try {
            this.recognition?.abort();
        } catch {
            // Not started.
        }
    },

    async submit(text) {
        unlockAudio();
        this.error = '';
        this.heard = text;
        this.state = 'thinking';
        this.stopMicrophone();
        this.$wire.set('message', text, false);
        await this.$wire.send();

        // Refused before reaching the AI (e.g. validation): no reply event came, so listen again.
        if (this.state === 'thinking') {
            this.listen();
        }
    },

    /** The typing fallback, also used where the browser cannot recognise speech. */
    typed() {
        if (this.state === 'ready') {
            this.state = 'paused';
        }
        this.submit(this.$wire.message);
    },

    toggleTyping() {
        this.typing = !this.typing || !this.recognition;

        if (this.typing) {
            this.stopMicrophone();
        } else if (this.state === 'listening') {
            this.openMicrophone();
        }
    },

    onReply(detail) {
        const { text, translation, finished } = Array.isArray(detail) ? detail[0] : detail;
        this.finishing = finished;

        if (this.state !== 'ended') {
            this.say(text, translation);
        }
    },

    onFailed() {
        if (this.inCall) {
            this.state = 'paused';
        }
    },

    togglePause() {
        if (this.state === 'paused') {
            this.error = '';
            this.listen();
            return;
        }

        window.stopSpeaking();
        this.stopMicrophone();
        this.state = 'paused';
    },

    repeat() {
        if (this.caption) {
            this.say(this.caption, this.captionVi);
        }
    },

    toggleSubtitles() {
        this.subtitles = !this.subtitles;

        try {
            localStorage.setItem('companion-subtitles', this.subtitles ? 'on' : 'off');
        } catch {
            // Storage blocked: the choice lasts for this page only.
        }
    },

    end() {
        window.stopSpeaking();
        this.stopMicrophone();
        this.state = 'ended';
        this.$root.style.setProperty('--mouth', '0');
    },
});

/**
 * Download a dashboard table as a CSV file. A byte-order mark leads the file so Excel reads the
 * Vietnamese text as UTF-8; the file name is the chart title and today's date.
 */
window.downloadCsv = (table, title) => {
    if (!table) {
        return;
    }

    const cell = (text) => `"${String(text).replace(/\s+/g, ' ').trim().replaceAll('"', '""')}"`;
    const rows = [...table.querySelectorAll('tr')].map((row) => [...row.children].map((c) => cell(c.textContent)).join(','));
    const blob = new Blob(['﻿' + rows.join('\r\n')], { type: 'text/csv;charset=utf-8' });
    const name = String(title).normalize('NFD').replace(/[̀-ͯ]/g, '').replace(/đ/gi, 'd')
        .replace(/[^a-z0-9]+/gi, '-').replace(/^-|-$/g, '').toLowerCase();

    const link = Object.assign(document.createElement('a'), {
        href: URL.createObjectURL(blob),
        download: `${name || 'bang'}-${new Date().toISOString().slice(0, 10)}.csv`,
    });
    link.click();
    // Revoking at once can cancel the download in some browsers.
    setTimeout(() => URL.revokeObjectURL(link.href), 1000);
};

/**
 * Badges (AM-053): shortly after a student does something on a page, ask the congratulation pop-up
 * to look for badges just earned. Only pages with the pop-up (student pages) ask, and a burst of
 * actions asks once.
 */
document.addEventListener('livewire:init', () => {
    let timer = null;

    window.Livewire.hook('commit', ({ component, succeed }) => {
        if (component.name === 'achievements.celebration') {
            return;
        }

        succeed(() => {
            if (!document.querySelector('[data-celebration]')) {
                return;
            }

            clearTimeout(timer);
            timer = setTimeout(() => window.Livewire.dispatch('achievements-check'), 1500);
        });
    });
});
