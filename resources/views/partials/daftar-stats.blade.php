{{-- Daftar stats row (streak, XP, level), Duolingo-style small pills. The level ("Pemula", "Penjelajah", ...) comes
     from the XP thresholds in config/journey.php; the tooltip/aside line explains what it means. Data: $journey. --}}
<span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-display text-sm font-extrabold text-coral-ink ring-1 ring-brand-line" title="{{ __('Hari beruntun kamu mencicil persiapan') }}" data-test="stat-streak">
    <x-icons.app-icon name="fire" variant="s" class="size-4 text-brand-orange" />
    <span class="num">{{ $journey->streak }}</span>
    <span class="sr-only">{{ __('hari beruntun') }}</span>
</span>

<span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-display text-sm font-extrabold text-honey-ink ring-1 ring-brand-line" title="{{ __('XP bertambah tiap kamu menyimpan jawaban') }}" data-test="stat-xp">
    <x-icons.app-icon name="bolt" variant="s" class="size-4 text-brand-gold" />
    <span class="num">{{ $journey->xp }}</span> XP
</span>

<span class="inline-flex items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-display text-sm font-extrabold text-sky-ink ring-1 ring-brand-line" title="{{ __('Levelmu naik otomatis tiap XP-mu bertambah') }}" data-test="stat-level">
    <x-icons.app-icon name="trophy" variant="s" class="size-4 text-brand-teal" />
    {{ __('Level :name', ['name' => $journey->badge]) }}
</span>
