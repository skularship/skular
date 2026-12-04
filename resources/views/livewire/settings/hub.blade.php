{{-- "Pengaturan" (App\Livewire\Settings\Hub): a short, grouped list of everything outside the Daftar path and the
     scholarships, then the sound switch and "Keluar". Group titles are editable by Admin Product ("ui:pengaturan.*"). --}}
<div class="mx-auto flex w-full max-w-2xl flex-col gap-6">
    <header class="flex items-center gap-4">
        <x-display.avatar :initials="$user->initials()" :name="$user->name" class="size-14 text-lg" />
        <div class="min-w-0">
            <h1 class="truncate text-2xl font-black text-brand-ink">{{ $user->name }}</h1>
            <p class="truncate text-sm text-zinc-500">{{ $user->email }}</p>
        </div>
    </header>

    @foreach ($groups as $group)
        <section data-test="settings-group-{{ $group['key'] }}">
            <h2 class="sk-label mb-2 px-1">
                <x-edit.text :key="'ui:pengaturan.'.$group['key'].'.title'" :default="$group['title']" :label="__('Pengaturan: judul grup')" />
            </h2>

            <ul class="sk-card divide-y divide-brand-line overflow-hidden border border-brand-line bg-white">
                @foreach ($group['rows'] as $row)
                    <li>
                        <a href="{{ $row['url'] }}" @unless ($row['test'] === 'admin') wire:navigate @endunless class="flex items-center gap-3.5 px-4 py-3.5 transition-colors hover:bg-brand-cream" data-test="settings-{{ $row['test'] }}">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl text-white {{ $row['grad'] }}">
                                <x-icons.app-icon :name="$row['icon']" variant="s" class="size-5" />
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ $row['label'] }}</span>
                                <span class="block truncate text-[0.8125rem] text-zinc-500">{{ $row['note'] }}</span>
                            </span>
                            <x-icons.app-icon name="chevron-right" class="size-4 text-zinc-400" />
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endforeach

    <livewire:settings.display-preferences />

    <section class="sk-card flex items-center justify-between gap-3 border border-brand-line bg-white px-4 py-3">
        <span class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ __('Efek suara') }}</span>
        <x-ui.sound-toggle />
    </section>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <x-actions.button type="submit" variant="outline" class="w-full justify-center" icon="arrow-right-start-on-rectangle" data-test="settings-logout">
            {{ __('Keluar') }}
        </x-actions.button>
    </form>

    <x-legal.links class="justify-center gap-x-3 gap-y-1 text-xs" link-class="text-zinc-500 hover:text-brand-teal" />
</div>
