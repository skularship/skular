{{-- Two-column layout of the settings pages (navigation + content slot). --}}
<div class="flex items-start max-md:flex-col">
    <div class="w-full pb-4 md:me-10 md:w-[220px]">
        <nav aria-label="{{ __('Akun dan keamanan') }}" class="flex gap-1.5 rounded-2xl border-2 border-brand-line bg-white p-1.5 md:flex-col md:gap-0.5">
            <a
                href="{{ route('profile.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 flex-1 items-center justify-center gap-3 rounded-xl px-3 py-0 font-display text-sm font-bold transition md:flex-none md:justify-start',
                    'bg-brand-gold text-brand-ink shadow-[0_3px_0_var(--color-brand-gold-edge)]' => request()->routeIs('profile.edit'),
                    'text-zinc-600 hover:bg-brand-cream hover:text-brand-teal' => ! request()->routeIs('profile.edit'),
                ])
            >
                {{ __('Profil') }}
            </a>

            <a
                href="{{ route('security.edit') }}"
                wire:navigate
                @class([
                    'flex min-h-10 flex-1 items-center justify-center gap-3 rounded-xl px-3 py-0 font-display text-sm font-bold transition md:flex-none md:justify-start',
                    'bg-brand-gold text-brand-ink shadow-[0_3px_0_var(--color-brand-gold-edge)]' => request()->routeIs('security.edit'),
                    'text-zinc-600 hover:bg-brand-cream hover:text-brand-teal' => ! request()->routeIs('security.edit'),
                ])
            >
                {{ __('Keamanan') }}
            </a>
        </nav>
    </div>

    <div class="flex-1 self-stretch max-md:pt-6">
        <h2 class="text-lg font-black text-brand-ink">{{ $heading ?? '' }}</h2>
        <p class="text-sm text-zinc-500">{{ $subheading ?? '' }}</p>

        <div class="mt-5 w-full max-w-lg">
            {{ $slot }}
        </div>
    </div>
</div>
