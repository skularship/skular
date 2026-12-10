{{-- "Rumah Data" (App\Livewire\DataHome, Langkah v2): the data a mentee fills once and every chosen scholarship
     reuses. One row per item: status label (Siap / Sebagian / Belum diisi / Pro, never a score), how many picks use
     it, and a tap to edit it where it lives. Copy stays minimal (minimize by default). --}}
<div class="mx-auto flex w-full max-w-2xl flex-col gap-5">
    <x-ui.page-hero
        tone="teal-deep"
        :back="route('dashboard')"
        :back-label="__('Kembali ke Daftar')"
        :eyebrow="__('Rumah Data')"
        :title="__('Isi sekali, kepakai di semua beasiswa')"
        :sub="__(':ready dari :total sudah siap', ['ready' => $ready, 'total' => count($items)])"
        data-test="data-home-hero"
    />

    <ul class="sk-card divide-y divide-brand-line overflow-hidden border border-brand-line bg-white" data-test="data-home-items">
        @foreach ($items as $item)
            <li>
                <a href="{{ $item['url'] }}" wire:navigate class="flex items-center gap-3.5 px-4 py-3.5 transition-colors hover:bg-brand-cream" data-test="data-{{ $item['key'] }}">
                    <span class="grid size-11 shrink-0 place-items-center rounded-xl text-white {{ $item['grad'] }}">
                        <x-icons.app-icon :name="$item['icon']" variant="s" class="size-5" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="flex flex-wrap items-center gap-2">
                            <span class="font-display text-[0.9375rem] font-extrabold text-brand-ink">{{ $item['title'] }}</span>
                            <x-ui.pill :variant="match ($item['status']) { 'siap' => 'leaf', 'sebagian' => 'honey', 'pro' => 'gold', default => 'neutral' }" data-test="data-{{ $item['key'] }}-status">
                                {{ match ($item['status']) { 'siap' => __('Siap'), 'sebagian' => __('Sebagian'), 'pro' => __('Pro'), default => __('Belum diisi') } }}
                            </x-ui.pill>
                        </span>
                        <span class="block truncate text-[0.8125rem] text-zinc-500">{{ $item['note'] }}</span>
                        @if ($item['used_by'] > 0)
                            <span class="mt-0.5 flex items-center gap-1 font-display text-xs font-bold text-brand-teal-deep">
                                <x-icons.app-icon name="link" class="size-3" />{{ __('Dipakai di :count beasiswamu', ['count' => $item['used_by']]) }}
                            </span>
                        @endif
                    </span>
                    <x-icons.app-icon name="chevron-right" class="size-4 text-zinc-400" />
                </a>
            </li>
        @endforeach
    </ul>

    <livewire:onboarding.product-tour tour="data_home" />
</div>
