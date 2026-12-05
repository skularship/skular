/**
 * Live Mentor AI page focus (revisi 2026-12-05): pages mark what the mentee can ask about with
 * data-mentor-focus="kind:ref" (+ data-mentor-label). window.skularMentorFocus() returns the marked element that is
 * most in view right now, so "jelasin soal ini" means the question on screen, even without tapping a button.
 */
function mentorFocus(prefix = null) {
    const middle = window.innerHeight / 2;
    let best = null;
    let bestScore = Infinity;

    document.querySelectorAll('[data-mentor-focus]').forEach((el) => {
        const value = el.getAttribute('data-mentor-focus') || '';
        if (prefix && !value.startsWith(prefix + ':')) {
            return;
        }
        const rect = el.getBoundingClientRect();
        if (rect.bottom <= 0 || rect.top >= window.innerHeight || rect.height === 0) {
            return;
        }
        // Prefer the element covering the middle of the screen, then the closest one to it.
        const score = rect.top <= middle && rect.bottom >= middle ? 0 : Math.min(Math.abs(rect.top - middle), Math.abs(rect.bottom - middle));
        if (score < bestScore) {
            bestScore = score;
            best = el;
        }
    });

    return best ? { focus: best.getAttribute('data-mentor-focus'), label: best.getAttribute('data-mentor-label') || '' } : null;
}

window.skularMentorFocus = mentorFocus;
