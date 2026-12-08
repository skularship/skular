{{-- One experience, one screen at a time (App\Livewire\Journey\ExperienceEditor), port of the ESTAFET
     ExperienceView: kategori, info, S-T-A-R-L (answer card with AI tidy for Aksi/Hasil/Pelajaran), win screen. --}}
<div class="mx-auto w-full max-w-[720px]">
    @if ($experience === null)
        <div class="mx-auto max-w-xs py-16"><x-ui.skeleton :lines="2" /></div>
    @elseif ($part === 'kategori')
        <x-ui.page-hero tone="tangerine" :back="route('journey.index')" :center="$center" :xp="5">
            <h1 class="mt-4 text-[26px] leading-[1.15] font-bold sm:text-[30px]">
                <x-edit.text :key="$content->key('experience', 'kategori', 'title')" :value="$content->experienceQuestion('kategori')['title'] ?? ''" :label="__('Judul pilih kategori')" />
            </h1>
            <p class="mt-1.5 text-[15px] opacity-80"><x-edit.text :key="$content->key('experience', 'kategori', 'help')" :value="$content->experienceQuestion('kategori')['help'] ?? ''" :label="__('Penjelasan pilih kategori')" /></p>
        </x-ui.page-hero>
        @error('category') <p class="mt-3 text-sm font-semibold text-coral-ink" role="alert">{{ $message }}</p> @enderror
        {{-- Even 2x4 / 4x2 grid of same-size cards; hover or long-press shows example names (revisi 2026-12-05). --}}
        <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4" data-tour="answer" data-test="category-grid">
            @php $chips = ['bg-coral-soft text-coral', 'bg-sky-soft text-sky', 'bg-leaf-soft text-leaf', 'bg-honey-soft text-honey', 'bg-tangerine-soft text-tangerine', 'bg-navy-soft text-navy', 'bg-coral-soft text-coral', 'bg-sky-soft text-sky']; @endphp
            @foreach ($categories as $position => $category)
                <button
                    type="button"
                    wire:click="pickCategory('{{ $category['key'] }}')"
                    x-data="{ tip: false, press: null }"
                    x-on:mouseenter="tip = true"
                    x-on:mouseleave="tip = false"
                    x-on:focus="tip = true"
                    x-on:blur="tip = false"
                    x-on:touchstart.passive="press = setTimeout(() => { tip = true; $sfx('select') }, 450)"
                    x-on:touchend="clearTimeout(press); if (tip) { $event.preventDefault(); setTimeout(() => tip = false, 1800) }"
                    x-on:touchmove.passive="clearTimeout(press)"
                    x-on:contextmenu.prevent
                    data-sfx="select"
                    data-test="category-{{ $category['key'] }}"
                    @class([
                        'sk-rise sk-btn-3d relative flex h-36 flex-col items-center justify-center gap-2.5 overflow-hidden rounded-[24px] border-2 bg-white px-2 text-center select-none sm:h-40',
                        'border-gold shadow-[0_4px_0_0_var(--color-brand-gold-edge)]' => $experience->category === $category['key'],
                        'border-line shadow-[0_4px_0_0_var(--color-line)] hover:border-sand' => $experience->category !== $category['key'],
                        'sk-rise-'.(($position % 4) + 1),
                    ])
                >
                    <span class="grid size-14 shrink-0 place-items-center rounded-2xl {{ $chips[$position % count($chips)] }}"><x-icons.app-icon :name="$category['icon']" class="size-[26px]" /></span>
                    <span class="line-clamp-2 min-h-10 font-display text-sm leading-tight font-bold text-ink">{{ $category['label'] }}</span>

                    @if (($category['examples'] ?? []) !== [])
                        <span
                            x-show="tip"
                            x-cloak
                            x-transition.opacity.duration.150ms
                            class="absolute inset-0 flex flex-col justify-center gap-1 bg-white/97 px-3 text-start"
                            data-test="category-examples-{{ $category['key'] }}"
                        >
                            <span class="font-display text-[11px] font-extrabold text-muted">{{ __('Misalnya') }}</span>
                            @foreach (array_slice($category['examples'], 0, 3) as $sample)
                                <span class="flex items-start gap-1.5 text-[12.5px] leading-snug text-ink"><span class="mt-1.5 size-1.5 shrink-0 rounded-full bg-gold"></span>{{ $sample }}</span>
                            @endforeach
                        </span>
                    @endif
                </button>
            @endforeach
        </div>
        <p class="mt-3 text-center text-xs text-muted">{{ __('Bingung pilih? Arahkan kursor atau tahan kartunya buat lihat contoh.') }}</p>
    @elseif ($part === 'info')
        <x-ui.page-hero tone="honey" :back="$back" :center="$center" :xp="5">
            <h1 class="mt-4 text-[26px] leading-[1.15] font-bold sm:text-[30px]">
                <x-edit.text :key="$content->key('experience', 'info', 'title')" :value="$content->experienceQuestion('info')['title'] ?? ''" :label="__('Judul info pengalaman')" />
            </h1>
            <p class="mt-1.5 text-[15px] opacity-80"><x-edit.text :key="$content->key('experience', 'info', 'help')" :value="$content->experienceQuestion('info')['help'] ?? ''" :label="__('Penjelasan info pengalaman')" /></p>
        </x-ui.page-hero>

        <div class="sk-rise mt-5 rounded-[24px] border border-line bg-white p-5" data-tour="answer">
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                <label class="sm:col-span-2">
                    <span class="font-display text-sm font-bold text-ink">{{ __('Nama kegiatan') }}</span>
                    <input wire:model="info.name" maxlength="160" class="mt-1.5 h-12 w-full rounded-2xl border-2 border-line px-4 text-base text-ink outline-none focus:border-gold" placeholder="{{ __('Contoh: Kelas kebun di desa KKN') }}" data-test="info-name" />
                    @error('info.name') <span class="mt-1 block text-[13px] font-semibold text-coral-ink">{{ $message }}</span> @enderror
                </label>
                <label>
                    <span class="font-display text-sm font-bold text-ink">{{ __('Peranmu') }}</span>
                    <input wire:model="info.role" maxlength="120" class="mt-1.5 h-12 w-full rounded-2xl border-2 border-line px-4 text-base text-ink outline-none focus:border-gold" placeholder="{{ __('Ketua tim') }}" data-test="info-role" />
                    @error('info.role') <span class="mt-1 block text-[13px] font-semibold text-coral-ink">{{ $message }}</span> @enderror
                </label>
                <label>
                    <span class="font-display text-sm font-bold text-ink">{{ __('Tahun') }}</span>
                    <input wire:model="info.year" inputmode="numeric" maxlength="4" class="num mt-1.5 h-12 w-full rounded-2xl border-2 border-line px-4 text-base text-ink outline-none focus:border-gold" placeholder="{{ now()->year }}" data-test="info-year" />
                    @error('info.year') <span class="mt-1 block text-[13px] font-semibold text-coral-ink">{{ $message }}</span> @enderror
                </label>
            </div>
            <p class="mt-4 font-display text-sm font-bold text-ink">{{ __('Jenjang waktu itu') }} <x-ui.hint>{{ __('Pengalaman SD, SMP, atau SMA juga boleh, apalagi kalau kamu baru semester awal.') }}</x-ui.hint></p>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($stages as $stage)
                    <button type="button" wire:click="setStage('{{ $stage }}')" data-sfx="select" data-test="stage-{{ \Illuminate\Support\Str::slug($stage) }}" @class([
                        'h-10 rounded-full border-2 px-4 font-display text-sm font-bold transition-colors',
                        'border-navy bg-navy text-white' => $info['stage'] === $stage,
                        'border-line bg-white text-body hover:border-sand' => $info['stage'] !== $stage,
                    ])>{{ $stage }}</button>
                @endforeach
            </div>
            @error('info.stage') <span class="mt-1 block text-[13px] font-semibold text-coral-ink">{{ $message }}</span> @enderror
            <p class="mt-4 font-display text-sm font-bold text-ink">{{ __('Tingkat') }}</p>
            <div class="mt-2 flex flex-wrap gap-2">
                @foreach ($levels as $level)
                    @php $is_on = $level === 'Lainnya' ? $level_other : (! $level_other && $info['level'] === $level); @endphp
                    <button type="button" wire:click="setLevel('{{ $level }}')" data-sfx="select" data-test="level-{{ \Illuminate\Support\Str::slug($level) }}" @class([
                        'h-10 rounded-full border-2 px-4 font-display text-sm font-bold transition-colors',
                        'border-navy bg-navy text-white' => $is_on,
                        'border-line bg-white text-body hover:border-sand' => ! $is_on,
                    ])>{{ $level }}</button>
                @endforeach
            </div>
            @if ($level_other)
                <input wire:model="info.level" maxlength="40" class="sk-pop-in mt-2 h-12 w-full rounded-2xl border-2 border-line px-4 text-base text-ink outline-none focus:border-gold sm:w-72" placeholder="{{ __('Tulis tingkatnya, misalnya Fakultas') }}" data-test="level-other" />
            @endif
            @error('info.level') <span class="mt-1 block text-[13px] font-semibold text-coral-ink">{{ $message }}</span> @enderror
            <p class="mt-4 font-display text-sm font-bold text-ink">{{ __('Status') }}</p>
            <div class="mt-2 flex gap-2">
                @foreach ($statuses as $status)
                    <button type="button" wire:click="setStatus('{{ $status }}')" data-sfx="select" @class([
                        'h-10 rounded-full border-2 px-4 font-display text-sm font-bold transition-colors',
                        'border-navy bg-navy text-white' => $info['status'] === $status,
                        'border-line bg-white text-body hover:border-sand' => $info['status'] !== $status,
                    ])>{{ $status }}</button>
                @endforeach
            </div>
        </div>

        <x-ui.cta-bar data-tour="cta">
            <x-actions.button size="lg" class="flex-1" icon-trailing="arrow-right" wire:click="saveInfo" loading="save" data-sfx="next" data-test="save-info">{{ __('Lanjut ke situasi') }}</x-actions.button>
        </x-ui.cta-bar>
    @elseif ($part === 'selesai')
        @php
            $complete_count = $snapshot->complete_count;
            $can_pick = (bool) $snapshot->unlocked['jagoan'];
            $category_label = collect($categories)->firstWhere('key', $experience->category)['label'] ?? '';
        @endphp
        <section class="sk-grad-sunrise relative overflow-hidden rounded-[32px] px-6 pt-10 pb-8 text-center" data-test="experience-done">
            <x-ui.confetti />
            <span class="sk-pop relative mx-auto grid size-24 place-items-center rounded-full bg-white text-leaf shadow-[0_6px_0_0_var(--color-brand-gold-edge)]">
                <x-icons.app-icon name="check" variant="m" class="size-12" />
            </span>
            <h1 class="sk-rise sk-rise-1 relative mt-6 text-[28px] leading-tight font-bold text-ink">
                {{ $experience->isComplete() ? __('Yes! Pengalaman ke-:count aman tersimpan', ['count' => $complete_count]) : __('Aman, sudah tersimpan') }}
            </h1>
            <p class="sk-rise sk-rise-2 relative mt-1 font-display text-[15px] font-bold text-honey-ink">
                {{ $can_pick ? __('Sekarang kamu udah bisa pilih jagoan') : __('Tinggal :left lagi, terus kamu bisa pilih jagoan', ['left' => max(0, $min - $complete_count)]) }}
            </p>
            <div class="sk-rise sk-rise-3 relative mt-4 flex justify-center gap-2">
                <x-ui.pill variant="white" icon="arrow-trending-up">{{ __(':xp XP', ['xp' => $snapshot->xp]) }}</x-ui.pill>
                @if ($xp_streak > 1)
                    <x-ui.pill variant="navy" icon="fire">{{ __('Streak :days hari', ['days' => $xp_streak]) }}</x-ui.pill>
                @endif
            </div>
        </section>

        <div class="mt-5 grid gap-3 sm:grid-cols-[1fr_1.4fr]">
            <div class="sk-rise sk-rise-2 sk-grad-ocean flex items-center gap-3 rounded-[24px] p-5 text-white">
                <span class="grid size-12 shrink-0 place-items-center rounded-2xl bg-white/90 text-brand-teal-deep"><x-icons.app-icon name="trophy" class="size-6" /></span>
                <div>
                    <p class="text-xs font-semibold text-white/80">{{ __('Levelmu sekarang') }}</p>
                    <p class="font-display text-lg font-black">{{ $snapshot->badge }}</p>
                    <p class="mt-0.5 text-xs leading-snug text-white/80">{{ __('Naik otomatis tiap XP-mu nambah.') }}</p>
                </div>
            </div>
            <div class="sk-rise sk-rise-3 rounded-[24px] border border-line bg-white p-5">
                <div class="flex items-center justify-between gap-2">
                    <x-journey.starl-strip :experience="$experience" size="sm" />
                    @if ($category_label !== '')
                        <x-ui.pill variant="coral">{{ $category_label }}</x-ui.pill>
                    @endif
                </div>
                <p class="mt-3 font-display text-base font-bold text-ink">{{ $experience->name }}</p>
                <p class="mt-1 line-clamp-2 text-[13px] text-muted">{{ $experience->action }}</p>
            </div>
        </div>

        <div class="mt-5">
            <div class="flex justify-between font-display text-[13px] font-bold text-muted">
                <span class="num">{{ __(':done dari :min pengalaman', ['done' => min($complete_count, $min), 'min' => $min]) }}</span><span>{{ __('Pilih jagoan') }}</span>
            </div>
            <div class="mt-2 h-3 rounded-full bg-surface-alt"><div class="h-full rounded-full bg-tangerine transition-[width] duration-700" style="width: {{ min(100, $complete_count / max(1, $min) * 100) }}%"></div></div>
        </div>

        {{-- Revisi 2026-12-05: never a dead end. Adding the next experience stays the main button; once Jagoan is open,
             picking it is the second choice. --}}
        <x-ui.cta-bar>
            @if ($can_pick)
                <x-actions.link-button variant="outline" size="lg" icon="trophy" :href="route('journey.jagoan')" wire:navigate data-test="experience-done-jagoan">{{ __('Pilih jagoan') }}</x-actions.link-button>
            @else
                <x-actions.link-button variant="outline" size="lg" :href="route('journey.index')" wire:navigate>{{ __('Peta') }}</x-actions.link-button>
            @endif
            <x-actions.link-button size="lg" class="flex-1" icon="plus" :href="route('journey.experience.new')" wire:navigate data-sfx="next" data-test="experience-done-add">{{ __('Tambah pengalaman ke-:n', ['n' => $complete_count + 1]) }}</x-actions.link-button>
        </x-ui.cta-bar>
    @else
        @php $optional = (bool) ($question['optional'] ?? false); @endphp
        <x-ui.page-hero :tone="$tone" :back="$back" :center="$center" :xp="$optional ? 15 : 10">
            <div class="mt-4 flex flex-wrap items-center justify-between gap-3" data-tour="starl">
                <x-journey.starl-strip :experience="$experience" :current="$part" />
                {{-- Revisi 2026-12-06 malam: the reward for a complete, detailed story is visible from the start. --}}
                @php($story_reward = (int) config('coins.effort.experience.good', 0) + (int) config('coins.effort.experience.great', 0))
                @if (config('coins.effort.enabled') && $story_reward > 0)
                    <span class="inline-flex min-h-7 items-center gap-1 rounded-full bg-white/80 ps-3 pe-1 font-display text-xs font-black text-sky-ink" data-test="story-reward">
                        <x-icons.diamond class="size-4" :glint="false" />{{ __('+:n kalau ceritamu lengkap', ['n' => $story_reward]) }}
                        <x-ui.hint>{{ __('Isi kelima bagian dengan lengkap, pakai angka atau hasil nyata, dan kata-katamu sendiri. Cerita setengah-setengah tidak dapat Diamond.') }}</x-ui.hint>
                    </span>
                @endif
                @if (filled($experience->name))
                    <span class="inline-flex min-h-7 max-w-[60%] items-center truncate rounded-full bg-white/80 px-3 font-display text-xs font-bold">{{ $experience->name }}</span>
                @endif
            </div>
            <h1 class="mt-4 text-[26px] leading-[1.15] font-bold text-balance sm:text-[30px]">
                <x-edit.text :key="$content->key('experience', $part, 'title')" :value="$question['title'] ?? ''" :label="__('Judul :part', ['part' => $question['name'] ?? $part])" />
            </h1>
            @if (filled($question['help'] ?? null))
                <p class="mt-1.5 max-w-xl text-[15px] leading-relaxed opacity-80"><x-edit.text :key="$content->key('experience', $part, 'help')" :value="$question['help']" :label="__('Penjelasan :part', ['part' => $question['name'] ?? $part])" /></p>
            @endif
            @if ($optional)
                <p class="mt-3 inline-flex min-h-7 items-center rounded-full bg-white/80 px-3 font-display text-xs font-bold">{{ __('Opsional, tapi sangat disarankan') }}</p>
            @endif
        </x-ui.page-hero>

        <div class="mt-5">
            @include('livewire.journey.partials.answer-card', [
                'mode' => $question['mode'] ?? 'M1',
                'placeholder' => $question['placeholder'] ?? '',
                'example' => $question['example'] ?? '',
                'examples' => $question['examples'] ?? [],
                'prompts' => $question['prompts'] ?? [],
                'rows' => 4,
                'prereq' => ['ok' => true, 'missing' => []],
                'draft_action' => 'requestDraft',
                'tidy_action' => 'requestTidy',
                'ai_remaining' => $ai_remaining,
                'input_id' => 'exp-'.$part,
            ])
        </div>

        <x-ui.cta-bar data-tour="cta">
            @if ($optional)
                <x-actions.button variant="outline" size="lg" wire:click="skip" data-sfx="skip">{{ __('Nanti') }}</x-actions.button>
            @endif
            @if (! ($question['no_tidy'] ?? false))
                <x-actions.button variant="outline" size="lg" icon="sparkles" wire:click="requestTidy" loading="ai.tidy" data-sfx="ai" data-test="request-tidy">
                    <span class="hidden sm:inline">{{ __('Rapikan AI') }}</span><span class="sm:hidden">{{ __('AI') }}</span>
                    <x-ui.diamond-cost class="ml-1" />
                </x-actions.button>
            @endif
            <x-actions.button size="lg" class="flex-1" icon-trailing="arrow-right" wire:click="save" loading="save" data-sfx="next" data-test="save-answer">{{ $save_label }}</x-actions.button>
        </x-ui.cta-bar>
    @endif
</div>
