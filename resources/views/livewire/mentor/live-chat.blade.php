{{-- Live Mentor AI (App\Livewire\Mentor\LiveChat, revisi 2026-12-05). A round floating button above "Laporkan" on
     every mentee page opens a chat sheet. The chip on top shows what the mentor reads: the question/step in view
     (window.skularMentorFocus, data-mentor-focus on the page) or the page itself. Template questions, the price of
     the next question (daily Diamond tiers), the answer-style setup on first open and reminders, and a feedback card
     when a session with answers is closed. Hidden on graded test runners and full-screen games. --}}
<div>
    @unless ($hidden)
        <div
            x-data="{
                panel: false,
                focus: null,
                label: '',
                refreshFocus() {
                    const f = window.skularMentorFocus ? window.skularMentorFocus() : null;
                    this.focus = f ? f.focus : null;
                    this.label = f && f.label ? f.label : document.title.replace(/\s*[—|-]\s*Skular\s*$/, '');
                },
                openPanel() {
                    this.refreshFocus();
                    this.panel = true;
                    if (! $wire.opened) { $wire.open(); }
                    this.$nextTick(() => this.$refs.input?.focus());
                },
                async closePanel() {
                    const ok = await $wire.requestClose();
                    if (ok) { this.panel = false; }
                },
                send() {
                    if ($wire.question.trim() === '') { return; }
                    this.refreshFocus();
                    $wire.send(this.focus, document.title);
                    this.showLoader();
                },
                {{-- Revisi 2026-12-10 (Farhan): no jump to the very bottom. The newest question sits at the top of the
                     chat so its answer starts right below it and reads from the start without scrolling back up. --}}
                pinQuestion(el) {
                    const box = this.$refs.scroller;
                    if (box && el) { box.scrollTop = Math.max(0, el.offsetTop - 12); }
                },
                showLoader() {
                    setTimeout(() => { const box = this.$refs.scroller; if (box) { box.scrollTop = box.scrollHeight; } }, 80);
                },
                pickMode(key) {
                    this.refreshFocus();
                    $wire.setMode(key, this.focus, document.title);
                    this.showLoader();
                },
                template(key) {
                    this.refreshFocus();
                    $wire.askTemplate(key, this.focus, document.title);
                    this.showLoader();
                },
                choose(index) {
                    this.refreshFocus();
                    $wire.choose(index, this.focus, document.title);
                },
            }"
            x-on:live-mentor-open.window="openPanel()"
            x-on:live-mentor-close.window="panel = false"
            x-on:keydown.escape.window="panel && closePanel()"
            x-on:scroll.window.passive.debounce.400ms="panel && refreshFocus()"
            data-no-reveal
            data-test="live-mentor"
        >
            {{-- Floating button --}}
            {{-- Revisi 2026-12-06: the wrapper carries the dock lift (float-dock.js) so it never covers a bar below. --}}
            <div x-show="! panel" class="fixed end-4 bottom-[calc(max(0.75rem,env(safe-area-inset-bottom))+9rem)] z-40 lg:end-6 lg:bottom-[5.5rem]" data-float-dock="mentor">
                <button
                    type="button"
                    x-on:click="openPanel()"
                    data-sfx="ai"
                    class="sk-btn-3d sk-btn--teal inline-flex h-12 items-center gap-2 rounded-full px-3 font-display text-sm font-black shadow-lg sm:ps-3 sm:pe-4"
                    aria-label="{{ __('Buka Live Mentor AI') }}"
                    data-tour="live-mentor"
                    data-test="live-mentor-open"
                >
                    <x-icons.app-icon name="sparkles" variant="s" class="size-5" />
                    {{-- QC 2026-12-05: icon only on phones so the floating buttons cover less of the page. --}}
                    <span class="hidden sm:inline">{{ __('Mentor') }}</span>
                </button>
            </div>

            {{-- Panel --}}
            <section
                x-show="panel"
                x-cloak
                x-transition:enter="transition duration-200 ease-out"
                x-transition:enter-start="opacity-0 translate-y-3"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition duration-150 ease-in"
                x-transition:leave-end="opacity-0 translate-y-3"
                class="fixed inset-x-2 bottom-[max(0.5rem,env(safe-area-inset-bottom))] z-50 flex h-[min(82dvh,40rem)] flex-col overflow-hidden rounded-[26px] border border-brand-line bg-white shadow-[0_30px_70px_-30px_rgb(27_27_24/0.55)] sm:inset-x-auto sm:end-4 sm:w-[25rem] lg:end-6 lg:bottom-6"
                role="dialog"
                aria-label="{{ __('Live Mentor AI') }}"
                data-test="live-mentor-panel"
            >
                <header class="flex items-start gap-3 border-b border-brand-line px-4 py-3">
                    <span class="sk-grad-ocean grid size-10 shrink-0 place-items-center rounded-2xl text-white"><x-icons.app-icon name="sparkles" variant="s" class="size-5" /></span>
                    <div class="min-w-0 flex-1">
                        <p class="font-display text-base font-black text-brand-ink">{{ __('Live Mentor AI') }}</p>
                        <p class="truncate text-xs text-zinc-500" data-test="live-mentor-context">
                            {{ __('Lagi bahas:') }} <span class="font-semibold text-brand-teal-deep" x-text="label || @js(__('halaman ini'))"></span>
                        </p>
                    </div>
                    {{-- Keputusan Farhan 2026-12-10: the conversation belongs to this page; "Mulai ulang" starts a fresh one. --}}
                    @if ($opened && $screen === 'chat' && $messages !== [])
                        <button type="button" wire:click="newSession" data-sfx="back" class="inline-flex h-9 items-center gap-1 rounded-full px-2.5 font-display text-xs font-extrabold text-brand-teal-deep hover:bg-brand-teal-soft" title="{{ __('Mulai obrolan baru') }}" data-test="live-mentor-new">
                            <x-icons.app-icon name="arrow-path" class="size-4" />{{ __('Mulai ulang') }}
                        </button>
                    @endif
                    <button type="button" x-on:click="closePanel()" data-sfx="back" class="grid size-9 place-items-center rounded-full text-zinc-500 hover:bg-zinc-100" aria-label="{{ __('Tutup') }}" data-test="live-mentor-close">
                        <x-icons.app-icon name="x-mark" class="size-5" />
                    </button>
                </header>

                @if (! $opened)
                    <div class="grid flex-1 place-items-center text-sm text-zinc-500"><x-loading.ai /></div>
                @elseif ($screen === 'setup')
                    {{-- First open (onboarding) and "Atur gaya": how should the mentor answer? --}}
                    <div class="flex-1 overflow-y-auto px-4 py-4" data-test="live-mentor-setup">
                        <p class="font-display text-lg font-black text-brand-ink">{{ __('Mau dijawab kayak gimana?') }}</p>
                        <p class="mb-4 text-xs text-zinc-500">{{ __('Bisa diubah lagi di Pengaturan.') }}</p>
                        @include('livewire.mentor.partials.preference-form', ['options' => $options, 'prefix' => 'prefs'])
                    </div>
                    <div class="flex gap-2 border-t border-brand-line p-3">
                        <x-actions.button type="button" wire:click="savePreferences" class="flex-1" data-test="live-mentor-save-prefs">{{ __('Simpan gayaku') }}</x-actions.button>
                        <x-actions.button type="button" variant="ghost" wire:click="skipSetup" data-test="live-mentor-skip-setup">{{ __('Nanti aja') }}</x-actions.button>
                    </div>
                @elseif ($screen === 'feedback')
                    {{-- After a session: how was it? The answer feeds the mentor's style for this mentee (and the crowd). --}}
                    <div class="flex-1 overflow-y-auto px-4 py-4" data-test="live-mentor-feedback">
                        <p class="font-display text-lg font-black text-brand-ink">{{ __('Gimana sesi mentornya?') }}</p>
                        <div class="mb-3"></div>
                        <div class="grid grid-cols-3 gap-2">
                            @foreach ($ratings as $value => $text)
                                <label class="cursor-pointer">
                                    <input type="radio" class="peer sr-only" value="{{ $value }}" wire:model="rating" data-test="live-mentor-rating-{{ $value }}">
                                    <span class="flex min-h-12 items-center justify-center rounded-2xl border-2 border-brand-line px-2 text-center font-display text-sm font-extrabold text-zinc-600 peer-checked:border-brand-teal peer-checked:bg-brand-teal-soft peer-checked:text-brand-teal-deep" data-sfx="select">{{ $text }}</span>
                                </label>
                            @endforeach
                        </div>
                        <p class="sk-label mt-4 mb-1.5 text-xs">{{ __('Yang paling terasa (boleh lebih dari satu)') }}</p>
                        <div class="flex flex-wrap gap-1.5">
                            @foreach ($feedback_tags as $key => $tag)
                                <label class="cursor-pointer">
                                    <input type="checkbox" class="peer sr-only" value="{{ $key }}" wire:model="tags" data-test="live-mentor-tag-{{ $key }}">
                                    <span class="inline-flex min-h-9 items-center rounded-full border-2 border-brand-line px-3 font-display text-xs font-extrabold text-zinc-600 peer-checked:border-brand-amber peer-checked:bg-honey-soft peer-checked:text-brand-ink" data-sfx="select">{{ $tag['label'] }}</span>
                                </label>
                            @endforeach
                        </div>
                        <input type="text" wire:model="note" maxlength="300" placeholder="{{ __('Opsional: ada yang mau kamu sampaikan?') }}" class="sk-field mt-4 text-sm" data-test="live-mentor-feedback-note">
                        @error('feedback')
                            <p class="mt-2 text-xs font-semibold text-coral-ink" role="alert">{{ $message }}</p>
                        @enderror
                    </div>
                    <div class="flex gap-2 border-t border-brand-line p-3">
                        <x-actions.button type="button" wire:click="submitFeedback" class="flex-1" data-test="live-mentor-send-feedback">{{ __('Kirim masukan') }}</x-actions.button>
                        <x-actions.button type="button" variant="ghost" wire:click="skipFeedback" data-test="live-mentor-skip-feedback">{{ __('Lewati') }}</x-actions.button>
                    </div>
                @else
                    <div class="relative flex flex-1 flex-col gap-3 overflow-y-auto overscroll-contain px-4 py-4" x-ref="scroller" data-test="live-mentor-messages">
                        @if ($messages === [])
                            <div class="rounded-2xl bg-brand-cream/70 p-3 text-sm text-zinc-700">
                                <p class="font-display font-extrabold text-brand-ink">{{ __('Tanya apa aja soal halaman ini.') }}</p>
                                <p class="mt-0.5 text-xs text-zinc-500">{{ __('Obrolan ini nyambung selama kamu di halaman ini.') }}</p>
                            </div>
                        @endif

                        @foreach ($messages as $index => $message)
                            @if ($message['role'] === 'user')
                                <div class="ms-8 self-end rounded-2xl rounded-br-md bg-brand-teal px-3 py-2 text-sm text-white" wire:key="lm-{{ $index }}" x-init="$nextTick(() => pinQuestion($el))" data-lm-ask>
                                    @if (filled($message['label'] ?? null))
                                        <p class="mb-0.5 text-[11px] font-bold text-white/70">{{ $message['label'] }}</p>
                                    @endif
                                    <p class="whitespace-pre-line">{{ $message['content'] }}</p>
                                </div>
                            @else
                                <div @class(['me-6 rounded-2xl rounded-bl-md px-3 py-2 text-sm', 'bg-brand-rose-soft text-red-900' => $message['error'] ?? false, 'bg-zinc-100 text-zinc-800' => ! ($message['error'] ?? false)]) wire:key="lm-{{ $index }}" data-test="live-mentor-answer">
                                    <div class="sk-prose text-sm">{!! \Illuminate\Support\Str::markdown($message['content'], ['html_input' => 'escape', 'allow_unsafe_links' => false]) !!}</div>
                                    @if (! ($message['error'] ?? false))
                                        <p class="mt-1 text-[11px] text-zinc-500">
                                            {{ trans_choice('{0} Gratis|[1,*] -:n Diamond', (int) ($message['cost'] ?? 0), ['n' => (int) ($message['cost'] ?? 0)]) }}@if ($message['profile'] ?? false) · {{ __('pakai profilmu') }}@endif
                                        </p>
                                    @endif
                                </div>
                                {{-- Keputusan Farhan 2026-12-10 ("kayak Claude"): the mentor's question back comes with simple
                                     choices to tap, plus "Tulis sendiri" for a free answer. Only under the last answer. --}}
                                @if ($loop->last && ($message['choices'] ?? []) !== [])
                                    <div class="me-6 flex flex-col gap-1.5" data-test="live-mentor-choices">
                                        @foreach ($message['choices'] as $choice_index => $choice)
                                            <button type="button" x-on:click="choose({{ $choice_index }})" wire:loading.attr="disabled" data-sfx="select" class="flex items-center gap-2 rounded-2xl border-2 border-brand-teal/30 bg-white px-3 py-2 text-left text-sm font-semibold text-brand-ink transition hover:border-brand-teal hover:bg-brand-teal-soft active:scale-[0.98]" data-test="live-mentor-choice-{{ $choice_index }}">
                                                <span class="grid size-6 shrink-0 place-items-center rounded-full bg-brand-teal-soft font-display text-xs font-black text-brand-teal-deep">{{ chr(65 + $choice_index) }}</span>
                                                <span class="min-w-0 flex-1">{{ $choice }}</span>
                                            </button>
                                        @endforeach
                                        <button type="button" x-on:click="$refs.input?.focus()" data-sfx="select" class="flex items-center gap-2 rounded-2xl border-2 border-dashed border-brand-line px-3 py-2 text-left text-sm font-semibold text-zinc-500 hover:border-brand-teal/50 hover:text-brand-ink" data-test="live-mentor-choice-own">
                                            <x-icons.app-icon name="pencil-square" class="size-5 shrink-0" />{{ __('Tulis sendiri') }}
                                        </button>
                                    </div>
                                @endif
                            @endif
                        @endforeach

                        @if ($remind_preferences)
                            <div class="flex items-center gap-3 rounded-2xl border-2 border-brand-amber/40 bg-honey-soft p-3 text-sm" data-test="live-mentor-pref-reminder">
                                <p class="flex-1 text-zinc-700">{{ __('Atur gaya jawaban mentor?') }}</p>
                                <x-actions.button type="button" size="sm" wire:click="editPreferences">{{ __('Atur') }}</x-actions.button>
                            </div>
                        @endif

                        <div wire:loading.flex wire:target="send, askTemplate, setMode, choose" class="me-6 items-center gap-2 rounded-2xl bg-zinc-100 px-3 py-2 text-sm text-zinc-500">
                            <x-loading.ai />
                        </div>
                    </div>

                    {{-- Role modes (masukan mentee 2026-12-06): the same mentor as a self-discovery coach, a contribution
                         brainstorm partner, or an interview assessor. Picking one asks its starter question.
                         Revisi 2026-12-09 (Farhan: "Live Mentor terlalu padat"): folded behind one small toggle. --}}
                    <div x-data="{ modes_open: false }" class="px-4 pb-1.5">
                    <button type="button" x-on:click="modes_open = ! modes_open" x-bind:aria-expanded="modes_open ? 'true' : 'false'" data-sfx="select" class="inline-flex items-center gap-1 font-display text-[11px] font-extrabold text-zinc-500 hover:text-brand-ink" data-test="live-mentor-modes-toggle">
                        <x-icons.app-icon name="sparkles" class="size-3.5" />
                        {{ __('Mode: :mode', ['mode' => data_get($modes, $mode.'.label', __('Mentor'))]) }}
                        <x-icons.app-icon name="chevron-down" class="size-3 transition" x-bind:class="modes_open && 'rotate-180'" />
                    </button>
                    <div x-show="modes_open" x-cloak class="mt-1.5 flex gap-1.5 overflow-x-auto" role="tablist" aria-label="{{ __('Mode mentor') }}" data-test="live-mentor-modes">
                        @foreach ($modes as $key => $item)
                            <button type="button" role="tab" aria-selected="{{ $mode === $key ? 'true' : 'false' }}" x-on:click="pickMode(@js($key)); modes_open = false" wire:loading.attr="disabled" data-sfx="select" @class([
                                'inline-flex shrink-0 items-center gap-1 rounded-full border-2 px-2.5 py-1 font-display text-xs font-extrabold transition',
                                'border-navy bg-navy text-white' => $mode === $key,
                                'border-brand-line bg-white text-zinc-600 hover:border-navy/40' => $mode !== $key,
                            ]) data-test="live-mentor-mode-{{ $key }}">
                                <x-icons.app-icon :name="$item['icon']" class="size-3.5" />{{ $item['label'] }}
                            </button>
                        @endforeach
                    </div>
                    </div>

                    {{-- Template questions: the question-in-view set when a question is on screen, else the page kind's. --}}
                    <div class="flex gap-1.5 overflow-x-auto px-4 pb-2" data-test="live-mentor-templates">
                        <template x-if="focus">
                            <div class="flex gap-1.5">
                                @foreach ($focus_templates as $key => $text)
                                    <button type="button" x-on:click="template(@js($key))" wire:loading.attr="disabled" data-sfx="ai" class="shrink-0 rounded-full border-2 border-brand-teal/30 bg-brand-teal-soft px-3 py-1.5 font-display text-xs font-extrabold text-brand-teal-deep hover:border-brand-teal" data-test="live-mentor-template-{{ $key }}">{{ $text }}</button>
                                @endforeach
                            </div>
                        </template>
                        <template x-if="! focus">
                            <div class="flex gap-1.5">
                                @foreach ($templates as $key => $text)
                                    <button type="button" x-on:click="template(@js($key))" wire:loading.attr="disabled" data-sfx="ai" class="shrink-0 rounded-full border-2 border-brand-teal/30 bg-brand-teal-soft px-3 py-1.5 font-display text-xs font-extrabold text-brand-teal-deep hover:border-brand-teal" data-test="live-mentor-template-{{ $key }}">{{ $text }}</button>
                                @endforeach
                            </div>
                        </template>
                    </div>

                    <form x-on:submit.prevent="send()" class="border-t border-brand-line p-3">
                        <div class="flex items-end gap-2">
                            <textarea
                                x-ref="input"
                                wire:model="question"
                                rows="1"
                                maxlength="{{ $max_length }}"
                                x-on:keydown.enter="if (! $event.shiftKey) { $event.preventDefault(); send(); }"
                                placeholder="{{ __('Tanya mentor…') }}"
                                class="sk-field max-h-28 min-h-11 flex-1 resize-none text-sm"
                                data-test="live-mentor-input"
                            ></textarea>
                            {{-- Revisi 2026-12-10: tanya pakai suara. Browser speech-to-text, gratis, tanpa unggah audio. --}}
                            <div
                                x-data="voiceDictation({ lang: 'id-ID' })"
                                x-on:voice-text="$wire.question = (($wire.question || '').trim() + ' ' + $event.detail).trim(); $nextTick(() => $refs.input?.focus())"
                                class="relative shrink-0"
                            >
                                <button
                                    type="button"
                                    x-on:click="toggle()"
                                    data-sfx="none"
                                    x-bind:aria-pressed="listening ? 'true' : 'false'"
                                    x-bind:class="listening ? 'sk-grad-coral text-white' : 'bg-coral-soft text-coral-ink hover:bg-coral-soft/70'"
                                    class="relative grid size-11 place-items-center rounded-2xl transition-colors"
                                    aria-label="{{ __('Tanya pakai suara') }}"
                                    data-test="live-mentor-voice"
                                >
                                    <span x-show="listening" x-cloak class="absolute inset-1.5 animate-ping rounded-xl bg-white/40 motion-reduce:animate-none" aria-hidden="true"></span>
                                    <x-icons.app-icon name="microphone" variant="s" class="relative size-5" />
                                </button>
                                <p x-show="(listening && interim !== '') || error !== ''" x-cloak class="absolute right-0 bottom-full mb-2 w-60 rounded-xl bg-coral-soft px-3 py-2 text-[12px] text-coral-ink shadow-sm" x-bind:class="error !== '' ? 'font-semibold' : 'italic'" x-text="error !== '' ? error : interim" aria-live="polite"></p>
                            </div>
                            <button type="submit" wire:loading.attr="disabled" wire:target="send, askTemplate, choose" data-sfx="ai" class="sk-btn-3d sk-btn--primary grid size-11 shrink-0 place-items-center rounded-2xl disabled:opacity-50" aria-label="{{ __('Kirim') }}" data-test="live-mentor-send">
                                <x-icons.app-icon name="paper-airplane" variant="s" class="size-5" />
                            </button>
                        </div>
                        @error('question')
                            <p class="mt-2 text-xs font-semibold text-coral-ink" role="alert" data-test="live-mentor-error">{{ $message }}</p>
                        @enderror
                        <div class="mt-2 flex flex-wrap items-center justify-between gap-x-3 gap-y-1 text-[11px] text-zinc-500">
                            <span data-test="live-mentor-price">
                                <strong class="num inline-flex items-center gap-0.5 text-brand-ink"><x-icons.diamond class="size-3.5" :glint="false" />{{ $next_cost }}</strong> {{ __('/ pertanyaan') }}
                                <x-ui.hint>{{ __('Naik tiap :n pertanyaan, reset tiap hari.', ['n' => $per_tier]) }}</x-ui.hint>
                            </span>
                            <span class="inline-flex items-center gap-2">
                                <span class="num inline-flex items-center gap-0.5"><x-icons.diamond class="size-3.5" :glint="false" />{{ number_format($balance, 0, ',', '.') }}</span>
                                <button type="button" wire:click="editPreferences" class="font-bold text-brand-teal-deep hover:underline" data-test="live-mentor-edit-prefs">{{ __('Atur gaya') }}</button>
                            </span>
                        </div>
                        {{-- Revisi 2026-12-06: free Diamond events placed here (Event Diamond gratis) and the earning ways the team switched on, folded. --}}
                        <livewire:wallet.diamond-events place="mentor" :compact="true" />
                        @if ($diamond_ways !== [])
                            <x-ui.fold :title="__('Cara dapat Diamond gratis')" icon="sparkles" class="mt-2 text-xs" data-test="live-mentor-diamond-ways">
                                <ul class="grid gap-1">
                                    @foreach ($diamond_ways as $way)
                                        <li class="flex items-center justify-between gap-2 rounded-xl bg-brand-cream/60 px-2.5 py-1.5">
                                            <span class="text-zinc-700">{{ $way['title'] }}</span>
                                            <span class="shrink-0 font-display font-black text-sky-ink">{{ $way['reward'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </x-ui.fold>
                        @endif
                    </form>
                @endif
            </section>
        </div>
    @endunless
</div>
