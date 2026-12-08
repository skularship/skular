{{-- "Coba soal contoh dulu" (revisi 2026-12-06): a few sample questions on the Try Out and Tes IQ start pages, so a
     mentee feels the real format before starting. The samples come from config (tryout.samples, iq.samples), are
     written by the team, and are never questions of the real test, so showing their answers leaks no key.
     Props: questions (list of {context?, question, options, answer (index), why}), title, sub. Alpine only. --}}
@props([
    'questions' => [],
    'title' => __('Coba soal contoh dulu'),
    'sub' => __('Rasain format soalnya sebelum mulai. Ini cuma pemanasan, nggak dihitung.'),
])

@if ($questions !== [])
    <section
        {{ $attributes->class(['sk-card flex flex-col gap-4 border-2 border-dashed border-brand-line bg-white p-5 sm:p-6']) }}
        x-data="{ samples: @js(array_values($questions)), at: 0, picked: null, done: 0, get q() { return this.samples[this.at] } }"
        data-test="sample-quiz"
    >
        <div class="flex flex-wrap items-start justify-between gap-2">
            <div>
                <h2 class="text-lg font-black text-brand-ink">{{ $title }}</h2>
                <p class="text-sm text-zinc-600">{{ $sub }}</p>
            </div>
            <span class="num rounded-full bg-brand-teal-soft px-3 py-1 font-display text-xs font-black text-brand-teal-deep"><span x-text="at + 1"></span>/<span x-text="samples.length"></span></span>
        </div>

        <p x-show="q.context" x-cloak class="rounded-2xl bg-brand-cream/70 px-4 py-3 text-[0.9375rem] leading-relaxed text-zinc-700" x-text="q.context"></p>
        <p class="font-display text-base font-extrabold text-brand-ink" x-text="q.question"></p>

        <div class="grid grid-cols-1 gap-2 sm:grid-cols-2">
            <template x-for="(option, i) in q.options" :key="at + '-' + i">
                <button
                    type="button"
                    x-on:click="if (picked === null) { picked = i; done++; $sfx(i === q.answer ? 'check' : 'uncheck') }"
                    x-bind:disabled="picked !== null"
                    x-bind:class="picked === null ? 'border-brand-line bg-white hover:border-brand-teal' : (i === q.answer ? 'border-leaf bg-leaf-soft text-leaf-ink' : (i === picked ? 'border-coral bg-coral-soft text-coral-ink' : 'border-brand-line bg-white opacity-60'))"
                    class="rounded-2xl border-2 px-4 py-3 text-left text-[0.9375rem] font-semibold transition"
                    data-sfx="none"
                    x-text="option"
                ></button>
            </template>
        </div>

        <div x-show="picked !== null" x-cloak class="sk-pop-in flex flex-col gap-3 rounded-2xl p-4" x-bind:class="picked === q.answer ? 'bg-leaf-soft' : 'bg-coral-soft'">
            <p class="font-display font-black" x-bind:class="picked === q.answer ? 'text-leaf-ink' : 'text-coral-ink'" x-text="picked === q.answer ? 'Mantap, bener!' : 'Hampir! Ini pembahasannya:'"></p>
            <p class="text-sm text-zinc-700" x-text="q.why"></p>
            <div class="flex flex-wrap gap-2">
                <button type="button" x-show="at + 1 < samples.length" x-on:click="at++; picked = null" class="sk-btn-3d sk-btn--teal rounded-2xl px-4 py-2 font-display text-sm font-black" data-sfx="next">{{ __('Soal contoh berikutnya') }}</button>
                <p x-show="at + 1 >= samples.length" class="font-display text-sm font-extrabold text-brand-ink">{{ __('Pemanasan beres! Sekarang gas tes aslinya di bawah.') }}</p>
            </div>
        </div>
    </section>
@endif
