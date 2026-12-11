{{--
    Kode referralmu (revisi 2026-12-10): code + copy/share, rename while unused, and for Pro the commission with a
    payout request. Rendered in Paket dan Tagihan. Component: App\Livewire\Premium\Referral.
--}}
@php
    use App\Support\Rupiah;

    $share_text = __('Pakai kode :code di Skular, kamu hemat 10% Pro 12 bulan. Yuk siapin beasiswa bareng!', ['code' => $code]).' '.route('premium');
    $progress = $payout_min > 0 ? min(100, (int) floor($earnings['available'] * 100 / $payout_min)) : 100;
@endphp

<x-ui.card id="kode-referral" class="flex scroll-mt-24 flex-col gap-4" data-test="billing-referral">
    <div class="flex flex-wrap items-start justify-between gap-3">
        <div>
            <h2 class="font-display font-extrabold text-brand-ink">{{ __('Kode referralmu') }}</h2>
            <p class="text-sm text-zinc-600">
                @if ($has_pro)
                    {{ __('Teman hemat 10%, kamu dapat :p% dari pembayarannya.', ['p' => $percent]) }}
                @else
                    {{ __('Teman hemat 10% Pro 12 bulan.') }}
                @endif
            </p>
        </div>
        @if ($has_pro && $earnings['closings'] > 0)
            <x-ui.pill variant="success">{{ trans_choice(':n teman bayar|:n teman bayar', $earnings['closings'], ['n' => $earnings['closings']]) }}</x-ui.pill>
        @endif
    </div>

    <div x-data="{ copied: false }" class="flex flex-wrap items-center gap-2">
        <p class="sk-referral-code num rounded-2xl border-2 border-dashed border-brand-teal/40 bg-brand-teal-soft px-4 py-2 font-display text-2xl font-black tracking-wider text-brand-teal-deep" data-test="referral-code">{{ $code }}</p>
        <button type="button" data-sfx="check" x-on:click="navigator.clipboard?.writeText(@js($code)); copied = true; setTimeout(() => copied = false, 1800)" class="sk-btn-3d sk-btn--outline rounded-2xl px-3 py-2 text-sm" data-test="referral-copy">
            <span x-text="copied ? @js(__('Tersalin!')) : @js(__('Salin'))"></span>
        </button>
        <button
            type="button"
            x-on:click="navigator.share ? navigator.share({ text: @js($share_text) }).catch(() => {}) : window.open('https://wa.me/?text=' + encodeURIComponent(@js($share_text)), '_blank', 'noopener')"
            class="sk-btn-3d sk-btn--primary rounded-2xl px-3 py-2 text-sm"
            data-test="referral-share"
        >{{ __('Bagikan') }}</button>
    </div>

    @if ($has_pro)
        <div class="grid gap-3 rounded-2xl bg-brand-cream/70 p-4" data-test="referral-earnings">
            <div class="flex flex-wrap items-end justify-between gap-2">
                <div>
                    <p class="sk-label text-xs text-zinc-500">{{ __('Komisi siap dicairkan') }}</p>
                    <p class="num font-display text-2xl font-black text-brand-ink">{{ Rupiah::format($earnings['available']) }}</p>
                </div>
                <p class="text-xs text-zinc-500">
                    {{ __('Total :earned', ['earned' => Rupiah::format($earnings['earned'])]) }}
                    @if ($earnings['pending'] > 0) &middot; {{ __('diproses :n', ['n' => Rupiah::format($earnings['pending'])]) }} @endif
                </p>
            </div>

            @if ($earnings['available'] < $payout_min)
                <div>
                    <div class="h-2 overflow-hidden rounded-full bg-white"><div class="h-full rounded-full sk-grad-leaf" style="width: {{ $progress }}%"></div></div>
                    <p class="mt-1 text-xs text-zinc-500">{{ __('Bisa dicairkan mulai :min.', ['min' => Rupiah::format($payout_min)]) }}</p>
                </div>
            @elseif ($earnings['pending'] === 0)
                <x-ui.fold :title="__('Cairkan komisi')" icon="banknotes" data-test="referral-payout">
                    <form wire:submit="requestPayout" class="grid gap-2">
                        <label class="grid gap-1 text-sm">
                            <span class="sk-label">{{ __('Ke mana?') }}</span>
                            <select wire:model="payout_method" class="sk-field" data-test="payout-method">
                                <option value="">{{ __('Pilih') }}</option>
                                @foreach ($methods as $method)
                                    <option value="{{ $method }}">{{ $method }}</option>
                                @endforeach
                            </select>
                        </label>
                        @error('payout_method') <p class="text-xs font-semibold text-coral-ink">{{ $message }}</p> @enderror
                        <input type="text" wire:model="payout_name" maxlength="100" placeholder="{{ __('Nama pemilik rekening / akun (+ nama bank)') }}" class="sk-field text-sm" data-test="payout-name">
                        @error('payout_name') <p class="text-xs font-semibold text-coral-ink">{{ $message }}</p> @enderror
                        <input type="text" inputmode="numeric" wire:model="payout_number" maxlength="30" placeholder="{{ __('Nomor rekening / HP') }}" class="sk-field text-sm" data-test="payout-number">
                        @error('payout_number') <p class="text-xs font-semibold text-coral-ink">{{ $message }}</p> @enderror
                        <x-actions.button type="submit" variant="primary" class="w-fit" data-test="payout-submit">{{ __('Cairkan :n', ['n' => Rupiah::format($earnings['available'])]) }}</x-actions.button>
                    </form>
                </x-ui.fold>
            @endif

            @if ($payouts->isNotEmpty())
                <ul class="grid gap-1 text-xs" data-test="referral-payouts">
                    @foreach ($payouts as $payout)
                        <li class="flex items-center justify-between gap-2 rounded-xl bg-white px-3 py-1.5">
                            <span>{{ $payout->created_at?->translatedFormat('j M') }} &middot; {{ $payout->method }}</span>
                            <span class="flex items-center gap-2"><b class="num">{{ Rupiah::format($payout->amount) }}</b><x-ui.pill :variant="$payout->status === 'paid' ? 'success' : ($payout->status === 'rejected' ? 'danger' : 'warning')">{{ $payout->statusLabel() }}</x-ui.pill></span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @elseif ($shop_open)
        <a href="{{ route('premium') }}" wire:navigate class="flex items-center justify-between gap-3 rounded-2xl bg-sky-soft px-4 py-3 text-sm text-sky-ink hover:bg-sky-soft/70" data-test="referral-pro-pitch">
            <span>{{ __('Jadi Pro: dapat :p% tiap teman bayar pakai kodemu.', ['p' => $percent]) }}</span>
            <x-icons.app-icon name="arrow-right" class="size-4 shrink-0" />
        </a>
    @endif

    @if ($changes_left > 0)
        <x-ui.fold :title="__('Ganti kode (sisa :n)', ['n' => $changes_left])" icon="pencil-square" class="text-sm" data-test="referral-rename">
            <form wire:submit="changeCode" class="flex flex-wrap items-start gap-2">
                <input type="text" wire:model="new_code" maxlength="{{ config('referral.code_max', 16) }}" placeholder="{{ __('Mis. SINTAJUARA') }}" class="sk-field flex-1 text-sm uppercase" data-test="referral-new-code">
                <x-actions.button type="submit" variant="outline" data-test="referral-save-code">{{ __('Simpan') }}</x-actions.button>
                @error('code') <p class="w-full text-xs font-semibold text-coral-ink" role="alert">{{ $message }}</p> @enderror
            </form>
            <p class="mt-1 text-xs text-zinc-500">{{ __('Bisa diganti selama belum ada teman yang bayar pakai kodemu.') }}</p>
        </x-ui.fold>
    @endif
</x-ui.card>
