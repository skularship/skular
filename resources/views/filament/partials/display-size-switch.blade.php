{{-- Topbar switch for the admin "Ukuran tampilan" (see display-size-head). --}}
<div class="sk-size" role="group" aria-label="Ukuran tampilan" title="Ukuran tampilan"
    x-data="{ size: document.documentElement.dataset.adminSize || 'kecil' }"
    x-on:sk-admin-size.window="size = $event.detail" data-test="admin-size">
    @foreach (['kecil' => 'Kecil', 'sedang' => 'Sedang', 'besar' => 'Besar'] as $key => $label)
        <button type="button" x-on:click="window.skAdminSize('{{ $key }}')" x-bind:aria-pressed="size === '{{ $key }}'">{{ $label }}</button>
    @endforeach
</div>
