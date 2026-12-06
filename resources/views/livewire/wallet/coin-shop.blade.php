{{-- Buy Diamond on /diamond (App\Livewire\Wallet\CoinShop): the Toko Diamond packs with their discounts and Snap. --}}
<div x-data="{ loading: false, @include('livewire.premium.partials.snap-open') }" x-on:open-snap.window="openSnap($event.detail)" id="isi-diamond" class="scroll-mt-24" data-test="wallet-coin-shop">
    @include('livewire.premium.partials.coins')
</div>
