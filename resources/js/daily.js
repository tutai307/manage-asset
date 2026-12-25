/**
 * Read-aloud step of the daily practice (Alpine component): record, then listen to yourself next
 * to the model. The recording lives in this page's memory only; it is never uploaded.
 */
window.readAloud = () => ({
    recorder: null,
    recording: false,
    blocked: false,
    url: null,
    player: null,
    left: false,

    async start() {
        window.stopSpeaking?.();
        this.player?.pause();

        if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
            this.blocked = true;
            return;
        }

        let stream;
        try {
            stream = await navigator.mediaDevices.getUserMedia({ audio: true });
        } catch {
            this.blocked = true;
            return;
        }

        const release = () => stream.getTracks().forEach((track) => track.stop());

        // The student moved on while the browser was asking for permission.
        if (this.left) {
            release();
            return;
        }

        const chunks = [];
        this.recorder = new MediaRecorder(stream);
        this.recorder.ondataavailable = (event) => chunks.push(event.data);
        this.recorder.onstop = () => {
            release();
            this.recording = false;
            this.forget();
            if (!this.left) {
                this.url = URL.createObjectURL(new Blob(chunks, { type: this.recorder.mimeType }));
            }
        };
        this.recorder.start();
        this.recording = true;
    },

    stop() {
        if (this.recorder?.state === 'recording') {
            this.recorder.stop();
        }
    },

    play() {
        window.stopSpeaking?.();
        this.player?.pause();
        this.player = new Audio(this.url);
        this.player.play();
    },

    forget() {
        if (this.url) {
            URL.revokeObjectURL(this.url);
            this.url = null;
        }
    },

    destroy() {
        this.left = true;
        this.stop();
        this.player?.pause();
        this.forget();
    },
});
