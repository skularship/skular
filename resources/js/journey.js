/**
 * Kenali Diri helpers (ESTAFET flow).
 *
 * 1. "Kata-katamu" meter (Alpine "journeyAnswer"): while the mentee rewrites
 *    an AI draft, it shows how much of the text is already their own words.
 *    It mirrors App\Services\OriginalityChecker (word 3-grams, words that were
 *    already the mentee's own before an AI tidy do not count as copied). The
 *    server computes the stored value again; this is only instant feedback.
 *    Farhan's decision: the meter warns, it never blocks saving.
 * 2. Folded explanations: an element with data-fold="closed" shows a small
 *    "Lihat penjelasan" chip and opens on click or Enter.
 */

/**
 * Lowercase words without punctuation.
 *
 * @param {string} text
 * @returns {string[]}
 */
const words = (text) =>
    String(text || '')
        .toLowerCase()
        .replace(/[^\p{L}\p{N}\s]+/gu, ' ')
        .split(/\s+/u)
        .filter((word) => word !== '');

/**
 * Word 3-grams; fewer than three words become one gram.
 *
 * @param {string[]} list
 * @returns {string[]}
 */
const grams = (list) => {
    if (list.length === 0) {
        return [];
    }

    if (list.length < 3) {
        return [list.join(' ')];
    }

    const out = [];

    for (let i = 0; i <= list.length - 3; i++) {
        out.push(`${list[i]} ${list[i + 1]} ${list[i + 2]}`);
    }

    return out;
};

/**
 * Grams of the AI text that were not already in the mentee's own text.
 *
 * @param {string} source
 * @param {string} own
 * @returns {Set<string>}
 */
const copiedSet = (source, own) => {
    const ownGrams = new Set(grams(words(own)));

    return new Set(grams(words(source)).filter((gram) => !ownGrams.has(gram)));
};

/**
 * Percent of the answer that is the mentee's own words (100 = nothing copied).
 *
 * @param {string} answer
 * @param {string} source
 * @param {string} own
 * @returns {number}
 */
export const originality = (answer, source, own = '') => {
    const answerGrams = grams(words(answer));
    const sourceSet = copiedSet(source, own);

    if (answerGrams.length === 0 || sourceSet.size === 0) {
        return 100;
    }

    const copied = answerGrams.filter((gram) => sourceSet.has(gram)).length;

    return Math.max(0, Math.min(100, Math.round(100 - (copied / answerGrams.length) * 100)));
};

/**
 * Sentences that are still (almost) the same as the AI text.
 *
 * @param {string} answer
 * @param {string} source
 * @param {string} own
 * @returns {string[]}
 */
export const copiedSentences = (answer, source, own = '') => {
    const sourceSet = copiedSet(source, own);

    if (sourceSet.size === 0) {
        return [];
    }

    return String(answer || '')
        .trim()
        .split(/(?<=[.!?])\s+|\n+/u)
        .map((sentence) => sentence.trim())
        .filter((sentence) => {
            const list = grams(words(sentence));

            if (sentence === '' || list.length === 0) {
                return false;
            }

            return list.filter((gram) => sourceSet.has(gram)).length / list.length >= 0.6;
        });
};

/**
 * Alpine component for one answer card.
 *
 * The answer is passed in as `value: $wire.entangle('answer')`, so typing
 * stays local and is sent with the next Livewire request.
 *
 * @param {{value?: string, source?: string, own?: string, target?: number}} options
 */
const journeyAnswer = ({ value = '', source = '', own = '', target = 60 } = {}) => ({
    value,
    source,
    own,
    target,

    /** @returns {string} Current answer. */
    text() {
        return String(this.value ?? '');
    },

    /** @returns {boolean} The answer started from an AI text. */
    get tracking() {
        return this.source !== '';
    },

    /** @returns {number} */
    get percent() {
        return originality(this.text(), this.source, this.own);
    },

    /** @returns {{label: string, tone: string}} */
    get level() {
        const value = this.percent;

        if (value >= this.target) {
            return { label: 'Sudah kata-katamu', tone: 'leaf' };
        }

        if (value >= Math.round(this.target * 0.6)) {
            return { label: 'Mulai jadi milikmu', tone: 'honey' };
        }

        return { label: 'Masih mirip teks AI', tone: 'coral' };
    },

    /** @returns {string[]} */
    get copied() {
        return copiedSentences(this.text(), this.source, this.own).slice(0, 2);
    },

    /** @returns {number} */
    get chars() {
        return this.text().trim().length;
    },

    /** @returns {Array<{ok: boolean, label: string, bonus?: boolean}>} */
    get strength() {
        const value = this.text().trim();

        return [
            { ok: value.length >= 20, label: 'Pakai kata-katamu sendiri' },
            { ok: value.split(/[.!?]+\s/).filter((part) => part.trim()).length >= 2 || value.length > 90, label: 'Cukup jelas, 2 kalimat atau lebih' },
            { ok: /\d|\p{Lu}\p{Ll}+\s\p{Lu}/u.test(value), label: 'Ada detail nyata: angka atau nama', bonus: true },
        ];
    },
});

/**
 * Toggle a folded explanation.
 *
 * @param {Element} element
 */
const toggleFold = (element) => {
    const next = element.getAttribute('data-fold') === 'closed' ? 'open' : 'closed';
    element.setAttribute('data-fold', next);
    element.setAttribute('aria-expanded', next === 'open' ? 'true' : 'false');
};

document.addEventListener('click', (event) => {
    const element = event.target instanceof Element ? event.target.closest('[data-fold]') : null;

    if (element !== null && !event.target.closest('a, button')) {
        toggleFold(element);
    }
});

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Enter' && event.key !== ' ') {
        return;
    }

    const element = event.target instanceof Element ? event.target.closest('[data-fold]') : null;

    if (element !== null && event.target === element) {
        event.preventDefault();
        toggleFold(element);
    }
});

document.addEventListener('alpine:init', () => {
    window.Alpine.data('journeyAnswer', journeyAnswer);
});
