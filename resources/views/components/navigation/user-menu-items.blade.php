{{-- Shared items of the user menu (Profil Diri & CV, Pengaturan Akun, Keluar). Prop: onClickString. --}}
@props([
    'onClickString' => 'open = false',
])

@php
    $user = auth()->user();
@endphp

<div class="flex items-center gap-2 px-1 py-1.5 text-start text-sm">
    <x-display.avatar :initials="$user->initials()" :name="$user->name" />

    <div class="grid flex-1 text-start text-sm leading-tight">
        <span class="truncate font-medium text-zinc-800">{{ $user->name }}</span>
        <span class="truncate text-zinc-500">{{ $user->email }}</span>
    </div>
</div>

<div class="my-1 h-px bg-zinc-200"></div>

<a
    href="{{ route('profiling') }}"
    wire:navigate
    x-on:click="{{ $onClickString }}"
    class="flex w-full items-center gap-3 rounded-lg px-2 py-1.5 text-start text-sm font-medium text-zinc-800 transition hover:bg-brand-amber/25"
>
    <x-icons.app-icon name="user-circle" variant="m" class="size-4 text-zinc-400" />
    {{ __('Profil Diri & CV') }}
</a>

<a
    href="{{ route('profile.edit') }}"
    wire:navigate
    x-on:click="{{ $onClickString }}"
    class="flex w-full items-center gap-3 rounded-lg px-2 py-1.5 text-start text-sm font-medium text-zinc-800 transition hover:bg-brand-amber/25"
>
    <x-icons.app-icon name="cog" variant="m" class="size-4 text-zinc-400" />
    {{ __('Pengaturan Akun') }}
</a>

<div class="my-1 h-px bg-zinc-200"></div>

<form method="POST" action="{{ route('logout') }}" class="w-full">
    @csrf
    <button
        type="submit"
        data-test="logout-button"
        class="flex w-full cursor-pointer items-center gap-3 rounded-lg px-2 py-1.5 text-start text-sm font-medium text-zinc-800 transition hover:bg-red-50 hover:text-red-600"
    >
        <x-icons.app-icon name="arrow-right-start-on-rectangle" variant="m" class="size-4 text-zinc-400" />
        {{ __('Keluar') }}
    </button>
</form>
