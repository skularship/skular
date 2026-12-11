{{--
    Cari cepat admin (revisi 2026-12-11): topbar button + Ctrl/Cmd+K modal that searches menus, Pengaturan Situs
    keys (dot = changed recently, red = new for you), and scholarships. Arrow keys move, Enter opens.
    The admin panel has no Tailwind build for app views, so layout uses inline styles + Filament components.
--}}
<div
    x-data="{ active: 0 }"
    x-on:keydown.window.ctrl.k.prevent="$dispatch('open-modal', { id: 'admin-quick-search' })"
    x-on:keydown.window.meta.k.prevent="$dispatch('open-modal', { id: 'admin-quick-search' })"
    style="display:flex;align-items:center"
>
    <button
        type="button"
        data-test="admin-quick-search"
        x-on:click="$dispatch('open-modal', { id: 'admin-quick-search' })"
        title="Cari menu, pengaturan, atau beasiswa (Ctrl + K)"
        style="display:inline-flex;align-items:center;gap:.4rem;padding:.35rem .7rem;border:1px solid rgba(0,0,0,.12);border-radius:.6rem;background:#fff;color:#52525b;font-size:.8rem;cursor:pointer"
    >
        <x-filament::icon icon="heroicon-m-magnifying-glass" style="width:1rem;height:1rem" />
        <span>Cari cepat</span>
        <kbd style="font-size:.65rem;padding:.05rem .3rem;border:1px solid rgba(0,0,0,.15);border-radius:.3rem;color:#71717a">Ctrl K</kbd>
    </button>

    <x-filament::modal id="admin-quick-search" width="2xl" heading="Cari cepat">
        <div
            x-on:open-modal.window="if ($event.detail.id === 'admin-quick-search') { $nextTick(() => $refs.input?.focus()) }"
            x-on:keydown.down.prevent="active = Math.min(active + 1, $root.querySelectorAll('[data-result]').length - 1)"
            x-on:keydown.up.prevent="active = Math.max(active - 1, 0)"
            x-on:keydown.enter.prevent="$root.querySelectorAll('[data-result]')[active]?.click()"
        >
            <x-filament::input.wrapper prefix-icon="heroicon-m-magnifying-glass">
                <x-filament::input
                    type="search"
                    x-ref="input"
                    wire:model.live.debounce.250ms="query"
                    x-on:input="active = 0"
                    placeholder="Ketik menu, pengaturan, atau nama beasiswa. Mis.: harga, voucher, LPDP"
                    autocomplete="off"
                    data-test="admin-quick-search-input"
                />
            </x-filament::input.wrapper>

            <div style="margin-top:.75rem;max-height:60vh;overflow-y:auto">
                @if (mb_strlen(trim($query)) < 2)
                    <p style="font-size:.8rem;color:#71717a">Ketik minimal 2 huruf. Titik merah = pengaturan baru diubah admin lain, titik oranye = diubah 7 hari terakhir.</p>
                @elseif ($results === [])
                    <p style="font-size:.85rem;color:#71717a">Tidak ada yang cocok dengan "{{ $query }}".</p>
                @else
                    <ul style="display:flex;flex-direction:column;gap:.15rem" data-test="admin-quick-search-results">
                        @foreach ($results as $index => $result)
                            <li wire:key="qs-{{ $index }}-{{ md5($result['url']) }}">
                                <a
                                    href="{{ $result['url'] }}"
                                    data-result
                                    x-on:mouseenter="active = {{ $index }}"
                                    x-bind:style="active === {{ $index }} ? { background: '#fdfaef', borderColor: '#f2c94c' } : { background: 'transparent', borderColor: 'transparent' }"
                                    style="display:flex;align-items:center;gap:.6rem;padding:.5rem .65rem;border:1px solid transparent;border-radius:.6rem;text-decoration:none;color:inherit"
                                >
                                    <span style="flex:none;font-size:.65rem;font-weight:600;padding:.1rem .4rem;border-radius:.4rem;background:{{ match ($result['kind']) { 'Pengaturan' => '#fcf3cf', 'Beasiswa' => '#d4ebef', default => '#f4f4f5' } }};color:#3f3f46">{{ $result['kind'] }}</span>
                                    <span style="min-width:0;flex:1">
                                        <span style="display:block;font-size:.875rem;font-weight:600;color:#18181b">
                                            {{ $result['label'] }}
                                            @if ($result['dot'] !== null)
                                                <span data-test="admin-quick-search-dot" title="{{ $result['dot'] === 'red' ? 'Baru diubah, belum kamu lihat' : 'Diubah beberapa hari terakhir' }}" style="display:inline-block;width:.5rem;height:.5rem;border-radius:9999px;margin-left:.3rem;vertical-align:middle;background:{{ $result['dot'] === 'red' ? '#ef4444' : '#f59e0b' }}"></span>
                                            @endif
                                        </span>
                                        <span style="display:block;font-size:.72rem;color:#71717a;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">{{ $result['context'] }}</span>
                                    </span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        </div>
    </x-filament::modal>
</div>
