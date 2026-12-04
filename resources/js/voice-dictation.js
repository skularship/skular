/**
 * "Curhat pakai suara" (Alpine "voiceDictation", revisi 2026-12-05): the mentee talks, the browser's own speech
 * recognition (Web Speech API) turns it into text, and every finished sentence is sent to the answer box with a
 * `voice-text` event (the answer card appends it to its textarea). Free: no AI call and no audio reaches Skular,
 * only the text the mentee then edits and saves. Firefox has no speech recognition, so the button explains that.
 */

/** Longest single dictation in milliseconds before it stops by itself. @type {number} */
const MAX_LISTEN_MS = 180000;

/**
 * The browser's SpeechRecognition constructor, or null.
 *
 * @returns {typeof SpeechRecognition|null}
 */
const recognitionClass = () => window.SpeechRecognition || window.webkitSpeechRecognition || null;

/**
 * Alpine component of the dictation button.
 *
 * @param {{ lang?: string }} config Recognition language (default id-ID).
 * @returns {object} Alpine component.
 */
const voiceDictation = (config = {}) => {
    // Browser objects stay outside Alpine's reactive proxies.
    let recognition = null;
    let stopTimer = null;
    let wanted = false;

    return {
        supported: recognitionClass() !== null,
        listening: false,
        interim: '',
        error: '',

        toggle() {
            this.listening ? this.stop() : this.start();
        },

        /**
         * Ask the browser for the microphone first, so Chrome shows its permission pop-up, then start listening.
         * The stream is closed right away: recognition opens its own.
         */
        async start() {
            const Recognition = recognitionClass();

            if (Recognition === null) {
                this.error = 'Browser ini belum bisa mengubah suara jadi teks. Coba Chrome atau Edge, ya.';

                return;
            }

            if (navigator.mediaDevices?.getUserMedia) {
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    stream.getTracks().forEach((track) => track.stop());
                } catch (problem) {
                    this.error = problem?.name === 'NotFoundError'
                        ? 'Mikrofonnya nggak kedetect. Colok atau nyalain dulu, ya.'
                        : 'Mikrofon masih diblokir. Klik ikon gembok di sebelah alamat web, ubah Mikrofon jadi Izinkan, lalu tekan lagi.';

                    return;
                }
            }

            this.error = '';
            this.interim = '';
            wanted = true;
            recognition = new Recognition();
            recognition.lang = config.lang || 'id-ID';
            recognition.continuous = true;
            recognition.interimResults = true;

            recognition.onresult = (event) => {
                let interim = '';

                for (let i = event.resultIndex; i < event.results.length; i++) {
                    const text = event.results[i][0].transcript.trim();

                    if (event.results[i].isFinal) {
                        if (text !== '') {
                            this.$dispatch('voice-text', text);
                        }
                    } else {
                        interim += ` ${text}`;
                    }
                }

                this.interim = interim.trim();
            };

            recognition.onerror = (event) => {
                if (event.error === 'not-allowed' || event.error === 'service-not-allowed') {
                    this.error = 'Mikrofon masih diblokir. Klik ikon gembok di sebelah alamat web, ubah Mikrofon jadi Izinkan, lalu tekan lagi.';
                    wanted = false;
                } else if (event.error === 'network') {
                    this.error = 'Pengenalan suara butuh koneksi internet. Cek koneksimu, ya.';
                    wanted = false;
                }
            };

            // Chrome ends a session after a pause; keep listening until the mentee taps stop.
            recognition.onend = () => {
                if (wanted) {
                    try {
                        recognition.start();

                        return;
                    } catch {
                        wanted = false;
                    }
                }

                this.finish();
            };

            try {
                recognition.start();
                this.listening = true;
                window.skularSfx?.suspend('dictation');
                stopTimer = setTimeout(() => this.stop(), MAX_LISTEN_MS);
            } catch {
                this.error = 'Mikrofon belum bisa dipakai. Coba lagi sebentar.';
                wanted = false;
            }
        },

        stop() {
            wanted = false;

            try {
                recognition?.stop();
            } catch {
                this.finish();
            }
        },

        finish() {
            clearTimeout(stopTimer);
            this.listening = false;
            this.interim = '';
            recognition = null;
            window.skularSfx?.resume('dictation');
        },

        destroy() {
            this.stop();
        },
    };
};

document.addEventListener('alpine:init', () => {
    window.Alpine.data('voiceDictation', voiceDictation);
});
